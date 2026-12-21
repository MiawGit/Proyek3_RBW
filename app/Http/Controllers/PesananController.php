<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusPesanan;
use App\Services\KeranjangService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    private const METODE_PEMBAYARAN = [
        'Virtual Account Bank',
        'QRIS / E-Wallet',
        'Kartu Kredit / Debit',
        'Gerai Retail',
    ];

    public function index(Request $request)
    {
        $pesananList = Pesanan::with(['status', 'items'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return view('pesanan.index', [
            'pesananList' => $pesananList,
        ]);
    }

    /** Buat pesanan dari keranjang (produk satuan + paket), validasi stok gabungan & kunci harga/diskon. */
    public function checkout(Request $request, KeranjangService $keranjang)
    {
        $data = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:120'],
            'no_telepon' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:500'],
            'kota' => ['required', 'string', 'max:80'],
            'kode_pos' => ['required', 'string', 'max:15'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $mentahProduk = $keranjang->mentahProduk();
        $mentahPaket = $keranjang->mentahPaket();

        if ($mentahProduk === [] && $mentahPaket === []) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang masih kosong.');
        }

        $pesanan = DB::transaction(function () use ($request, $data, $mentahProduk, $mentahPaket) {
            $pakets = $mentahPaket !== []
                ? Paket::with('items')->whereIn('id', array_keys($mentahPaket))->get()->keyBy('id')
                : collect();

            $kebutuhan = [];
            foreach ($mentahProduk as $pid => $qty) {
                if ((int) $qty > 0) {
                    $kebutuhan[(int) $pid] = ($kebutuhan[(int) $pid] ?? 0) + (int) $qty;
                }
            }

            foreach ($mentahPaket as $pkId => $pQty) {
                $pQty = (int) $pQty;
                $paket = $pakets->get((int) $pkId);
                if (! $paket || ! $paket->aktif || $paket->items->isEmpty() || $pQty <= 0) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Salah satu paket di keranjang tidak lagi tersedia.',
                    ]);
                }
                foreach ($paket->items as $item) {
                    $kebutuhan[$item->produk_id] = ($kebutuhan[$item->produk_id] ?? 0) + ($item->qty * $pQty);
                }
            }

            $produkMap = Produk::whereIn('id', array_keys($kebutuhan))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $tampilSatuanIds = $mentahProduk !== []
                ? Produk::tampil()->whereIn('id', array_keys($mentahProduk))->pluck('id')->flip()
                : collect();

            foreach ($mentahProduk as $pid => $qty) {
                if (! $tampilSatuanIds->has((int) $pid)) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Sebagian produk satuan di keranjang belum Siap Dijual (BR-01).',
                    ]);
                }
            }

            foreach ($kebutuhan as $pid => $butuh) {
                $produk = $produkMap->get($pid);
                if (! $produk || ($produk->stok !== null && $butuh > $produk->stok)) {
                    $nama = $produk?->nama_lengkap ?? 'Produk';
                    $sisa = $produk?->stok ?? 0;
                    throw ValidationException::withMessages([
                        'keranjang' => "Stok {$nama} hanya tersisa {$sisa} pcs (BR-02).",
                    ]);
                }
                if ($produk->stok !== null) {
                    $produk->decrement('stok', $butuh);
                }
            }

            $lines = [];
            $subtotal = 0;
            $nominalDiskon = 0;
            $jumlahItemPaket = 0;

            foreach ($mentahProduk as $pid => $qty) {
                $qty = (int) $qty;
                $produk = $produkMap->get((int) $pid);
                $lineSub = $produk->harga * $qty;
                $subtotal += $lineSub;

                $lines[] = [
                    'produk_id' => $produk->id,
                    'paket_id' => null,
                    'nama_produk' => $produk->nama_lengkap,
                    'nama_paket' => null,
                    'harga_satuan' => $produk->harga,
                    'qty' => $qty,
                    'is_paket_sale' => false,
                    'subtotal' => $lineSub,
                ];
            }

            foreach ($mentahPaket as $pkId => $pQty) {
                $pQty = (int) $pQty;
                $paket = $pakets->get((int) $pkId);
                $paketNormal = 0;

                foreach ($paket->items as $item) {
                    $produk = $produkMap->get($item->produk_id);
                    $qtyKomponen = $item->qty * $pQty;
                    $lineSub = $produk->harga * $qtyKomponen;
                    $paketNormal += $lineSub;

                    $lines[] = [
                        'produk_id' => $produk->id,
                        'paket_id' => $paket->id,
                        'nama_produk' => $produk->nama_lengkap,
                        'nama_paket' => $paket->nama,
                        'harga_satuan' => $produk->harga,
                        'qty' => $qtyKomponen,
                        'is_paket_sale' => true,
                        'subtotal' => $lineSub,
                    ];
                }

                $hargaNormalSatuanPaket = (int) ($paketNormal / $pQty);
                $hargaJualPaket = $paket->harga_paket !== null
                    ? min($paket->harga_paket, $hargaNormalSatuanPaket)
                    : max(0, $hargaNormalSatuanPaket - (int) round(($hargaNormalSatuanPaket * $paket->persen_diskon) / 100));

                $diskonPaket = max(0, $hargaNormalSatuanPaket - $hargaJualPaket) * $pQty;

                $subtotal += $paketNormal;
                $nominalDiskon += $diskonPaket;
                $jumlahItemPaket += $pQty;
            }

            $total = max(0, $subtotal - $nominalDiskon);
            $persenDiskon = $subtotal > 0 ? round(($nominalDiskon / $subtotal) * 100, 2) : 0.0;

            $pesanan = Pesanan::create([
                'nomor_pesanan' => $this->buatNomorPesanan(),
                'user_id' => $request->user()->id,
                'status_pesanan_id' => StatusPesanan::MENUNGGU_PEMBAYARAN,
                'nama_penerima' => $data['nama_penerima'],
                'no_telepon' => $data['no_telepon'],
                'alamat' => $data['alamat'],
                'kota' => $data['kota'],
                'kode_pos' => $data['kode_pos'],
                'catatan' => $data['catatan'] ?? null,
                'subtotal' => $subtotal,
                'jumlah_item_paket' => $jumlahItemPaket,
                'persen_diskon' => $persenDiskon,
                'nominal_diskon' => $nominalDiskon,
                'total' => $total,
                'batas_bayar_at' => now()->addHours(24),
            ]);

            $pesanan->items()->createMany($lines);

            return $pesanan;
        });

        $keranjang->kosongkan();

        return redirect()
            ->route('pesanan.bayar', $pesanan)
            ->with('success', "Pesanan {$pesanan->nomor_pesanan} dibuat. Silakan selesaikan pembayaran.");
    }

    public function bayar(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        $this->pastikanPemilik($request, $pesanan);
        $pesanan->load(['items', 'status', 'user']);

        $snapError = null;

        if ($pesanan->status_pesanan_id === StatusPesanan::MENUNGGU_PEMBAYARAN && blank($pesanan->snap_token)) {
            try {
                $snap = $midtrans->buatTransaksi($pesanan);
                $pesanan->update([
                    'snap_token' => $snap['token'],
                    'snap_url' => $snap['redirect_url'],
                ]);
            } catch (\Throwable $e) {
                report($e);
                $snapError = 'Gagal terhubung ke Midtrans. Silakan coba lagi atau muat ulang halaman.';
            }
        }

        $clientKey = (string) config('midtrans.client_key');
        $clientKeyValid = $clientKey !== '' && (config('midtrans.is_production')
            ? str_starts_with($clientKey, 'Mid-client-')
            : str_starts_with($clientKey, 'SB-Mid-client-'));

        return view('pesanan.bayar', [
            'pesanan' => $pesanan,
            'metodeList' => self::METODE_PEMBAYARAN,
            'snapError' => $snapError,
            'clientKeyValid' => $clientKeyValid,
        ]);
    }

    /** Buat token Snap baru bila token lama sudah tidak dipakai / pembayaran perlu diulang. */
    public function buatUlangPembayaran(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        $this->pastikanPemilik($request, $pesanan);

        if ($pesanan->status_pesanan_id !== StatusPesanan::MENUNGGU_PEMBAYARAN) {
            return redirect()->route('pesanan.bayar', $pesanan)
                ->with('error', 'Pesanan ini tidak lagi menunggu pembayaran.');
        }

        try {
            $snap = $midtrans->buatTransaksi($pesanan->load('items'));
            $pesanan->update([
                'snap_token' => $snap['token'],
                'snap_url' => $snap['redirect_url'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('pesanan.bayar', $pesanan)
                ->with('error', 'Gagal memperbarui pembayaran Midtrans. Coba lagi beberapa saat.');
        }

        return redirect()->route('pesanan.bayar', $pesanan)
            ->with('success', 'Pembayaran Midtrans berhasil diperbarui.');
    }

    /** Pembeli kembali dari Snap: status tidak diambil dari URL, tapi ditanyakan ke Midtrans. */
    public function selesaiBayar(Request $request, Pesanan $pesanan, MidtransService $midtrans)
    {
        $this->pastikanPemilik($request, $pesanan);

        if ($pesanan->status_pesanan_id === StatusPesanan::MENUNGGU_PEMBAYARAN) {
            try {
                $data = $midtrans->cekStatus($pesanan);

                if ($data && (int) round((float) ($data['gross_amount'] ?? 0)) === (int) $pesanan->total) {
                    $pesanan->terapkanStatusMidtrans($data);
                    $pesanan->refresh();
                }
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('pesanan.bayar', $pesanan)
                    ->with('error', 'Status pembayaran belum bisa dicek. Silakan coba lagi.');
            }
        }

        if ($pesanan->status_pesanan_id === StatusPesanan::LUNAS) {
            return redirect()->route('pesanan.bayar', $pesanan)
                ->with('success', "Pembayaran pesanan {$pesanan->nomor_pesanan} berhasil diterima.");
        }

        if ($pesanan->status_pesanan_id === StatusPesanan::KEDALUWARSA) {
            return redirect()->route('pesanan.bayar', $pesanan)
                ->with('error', 'Pembayaran kedaluwarsa dan stok telah dikembalikan.');
        }

        if ($pesanan->status_pesanan_id === StatusPesanan::DIBATALKAN) {
            return redirect()->route('pesanan.bayar', $pesanan)
                ->with('error', 'Pembayaran gagal atau dibatalkan dan stok telah dikembalikan.');
        }

        return redirect()->route('pesanan.bayar', $pesanan)
            ->with('error', 'Status pembayaran masih menunggu. Selesaikan pembayaran lalu cek lagi.');
    }

    public function konfirmasiBayar(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($request, $pesanan);

        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:'.implode(',', self::METODE_PEMBAYARAN)],
        ]);

        if ($pesanan->status_pesanan_id !== StatusPesanan::MENUNGGU_PEMBAYARAN) {
            return redirect()->route('pesanan.index')->with('error', 'Pesanan ini tidak lagi menunggu pembayaran.');
        }

        $pesanan->update([
            'status_pesanan_id' => StatusPesanan::LUNAS,
            'metode_pembayaran' => $data['metode_pembayaran'],
            'dibayar_at' => now(),
        ]);

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Pembayaran pesanan {$pesanan->nomor_pesanan} berhasil dikonfirmasi.");
    }

    public function kedaluwarsa(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($request, $pesanan);

        $berubah = DB::transaction(function () use ($pesanan) {
            $locked = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            if ($locked->status_pesanan_id !== StatusPesanan::MENUNGGU_PEMBAYARAN) {
                return false;
            }

            $locked->update(['status_pesanan_id' => StatusPesanan::KEDALUWARSA]);
            $locked->kembalikanStok();

            return true;
        });

        if (! $berubah) {
            return redirect()->route('pesanan.index')->with('error', 'Status pesanan sudah berubah.');
        }

        return redirect()
            ->route('pesanan.index')
            ->with('error', "Pesanan {$pesanan->nomor_pesanan} kedaluwarsa dan stok telah dikembalikan (BR-08).");
    }

    public function batalkan(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($request, $pesanan);

        $berubah = DB::transaction(function () use ($pesanan) {
            $locked = Pesanan::lockForUpdate()->findOrFail($pesanan->id);

            if ($locked->status_pesanan_id !== StatusPesanan::MENUNGGU_PEMBAYARAN) {
                return false;
            }

            $locked->update(['status_pesanan_id' => StatusPesanan::DIBATALKAN]);
            $locked->kembalikanStok();

            return true;
        });

        if (! $berubah) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Pesanan yang sudah dibayar tidak dapat dibatalkan oleh customer (BR-10).');
        }

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Pesanan {$pesanan->nomor_pesanan} dibatalkan dan stok dikembalikan (BR-10).");
    }

    public function terima(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($request, $pesanan);

        if ($pesanan->status_pesanan_id !== StatusPesanan::DIKIRIM) {
            return redirect()->route('pesanan.index')->with('error', 'Pesanan belum berstatus Dikirim.');
        }

        $pesanan->update([
            'status_pesanan_id' => StatusPesanan::SELESAI,
            'selesai_at' => now(),
        ]);

        return redirect()
            ->route('pesanan.index')
            ->with('success', "Terima kasih! Pesanan {$pesanan->nomor_pesanan} telah selesai.");
    }

    private function pastikanPemilik(Request $request, Pesanan $pesanan): void
    {
        abort_unless($pesanan->user_id === $request->user()->id, 403);
    }

    private function buatNomorPesanan(): string
    {
        $urutan = (Pesanan::max('id') ?? 0) + 1001;

        return 'INV-'.date('Ymd').'-'.$urutan;
    }
}
