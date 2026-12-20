<?php

namespace App\Http\Controllers;

use App\Models\TokoPesanan;
use App\Models\TokoProduk;
use App\Services\MidtransService;
use App\Support\StatusPembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TokoController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    public function index(Request $request)
    {
        $produk = TokoProduk::when($request->q, fn ($q, $cari) => $q->where('nama', 'like', "%{$cari}%"))
            ->orderBy('nama')->paginate(12)->withQueryString();

        return view('toko.index', compact('produk'));
    }

    public function form(TokoProduk $produk)
    {
        return view('toko.checkout', compact('produk'));
    }

    public function bayar(Request $request, TokoProduk $produk)
    {
        $data = $request->validate([
            'nama_pembeli' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'telepon' => 'required|string|max:20',
            'jumlah' => 'required|integer|min:1|max:10',
        ]);

        if (! $produk->cukup($data['jumlah'])) {
            return back()->withErrors(['jumlah' => 'Stok tidak cukup.'])->withInput();
        }

        // Harga selalu dari database, bukan dari form.
        $pesanan = DB::transaction(function () use ($data, $produk) {
            $pesanan = TokoPesanan::create([
                'kode' => 'RBW-'.now()->format('ymd').'-'.Str::upper(Str::random(10)),
                'nama_pembeli' => $data['nama_pembeli'],
                'email' => $data['email'],
                'telepon' => $data['telepon'],
                'total' => $produk->harga * $data['jumlah'],
                'status' => StatusPembayaran::MENUNGGU,
            ]);

            $pesanan->item()->create([
                'produk_id' => $produk->id,
                'nama' => $produk->nama,
                'harga' => $produk->harga,
                'jumlah' => $data['jumlah'],
            ]);

            return $pesanan;
        });

        try {
            $snap = $this->midtrans->buatTransaksi($pesanan->load('item'));
            $pesanan->update([
                'snap_token' => $snap['token'],
                'snap_url' => $snap['redirect_url'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('toko.pesanan', $pesanan)
                ->with('error', 'Pesanan sudah dibuat, tetapi koneksi ke Midtrans gagal. Silakan buat ulang pembayaran.');
        }

        return redirect()->route('toko.pesanan', $pesanan)
            ->with('success', 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran.');
    }

    /** Buat token baru untuk pesanan yang masih menunggu (misalnya token lama kedaluwarsa). */
    public function bayarUlang(TokoPesanan $pesanan)
    {
        if ($pesanan->status !== StatusPembayaran::MENUNGGU) {
            return redirect()->route('toko.pesanan', $pesanan)
                ->with('error', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        try {
            $snap = $this->midtrans->buatTransaksi($pesanan->load('item'));
            $pesanan->update([
                'snap_token' => $snap['token'],
                'snap_url' => $snap['redirect_url'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('toko.pesanan', $pesanan)
                ->with('error', 'Gagal menghubungi Midtrans. Coba lagi beberapa saat.');
        }

        return redirect()->route('toko.pesanan', $pesanan)
            ->with('success', 'Pembayaran baru berhasil dibuat.');
    }

    public function pesanan(TokoPesanan $pesanan)
    {
        return view('toko.pesanan', ['pesanan' => $pesanan->load('item')]);
    }

    /** Pembeli kembali dari Snap. Status tidak diambil dari URL, tapi ditanyakan ke Midtrans. */
    public function selesai(TokoPesanan $pesanan)
    {
        try {
            $data = $this->midtrans->cekStatus($pesanan);

            if ($data && (int) round((float) ($data['gross_amount'] ?? 0)) === $pesanan->total) {
                $pesanan->terapkanStatus($data);
                $pesanan->refresh();
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('toko.pesanan', $pesanan)
                ->with('error', 'Status pembayaran belum bisa dicek. Silakan coba lagi.');
        }

        $pesan = match ($pesanan->status) {
            StatusPembayaran::DIBAYAR => 'Pembayaran berhasil diterima.',
            StatusPembayaran::GAGAL => 'Pembayaran gagal atau kedaluwarsa.',
            StatusPembayaran::REFUND => 'Pembayaran telah dikembalikan.',
            default => 'Status pembayaran masih menunggu. Selesaikan pembayaran lalu cek lagi.',
        };

        return redirect()->route('toko.pesanan', $pesanan)->with('success', $pesan);
    }
}
