<?php

namespace App\Http\Controllers;

use App\Models\Jenis;
use App\Models\Paket;
use App\Models\PaketItem;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusKesiapan;
use App\Models\StatusPesanan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OperasionalController extends Controller
{
    public function ringkasan(Request $request)
    {
        $terbayar = Pesanan::whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR);
        $pendapatan = (clone $terbayar)->sum('total');
        $jumlahPesananLunas = (clone $terbayar)->count();
        $itemTerjual = (int) DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->sum('pesanan_item.qty');

        $stokSiap = (int) Produk::where('status_kesiapan_id', 4)->whereNotNull('stok')->sum('stok');
        $stokLama = (int) Produk::where('jenis_stok', Produk::STOK_LAMA)->whereNotNull('stok')->sum('stok');
        $jumlahPaketAktif = Paket::where('aktif', true)->count();

        $penjualanPerJenis = DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->join('produk', 'produk.id', '=', 'pesanan_item.produk_id')
            ->join('ref_jenis', 'ref_jenis.id', '=', 'produk.jenis_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->groupBy('ref_jenis.nama')
            ->selectRaw('ref_jenis.nama as jenis, SUM(pesanan_item.subtotal) as omzet')
            ->orderByDesc('omzet')
            ->get();

        return view('operasional.ringkasan', [
            'area' => $this->area($request),
            'pendapatan' => $pendapatan,
            'jumlahPesananLunas' => $jumlahPesananLunas,
            'itemTerjual' => $itemTerjual,
            'stokSiap' => $stokSiap,
            'stokLama' => $stokLama,
            'jumlahPaketAktif' => $jumlahPaketAktif,
            'penjualanPerJenis' => $penjualanPerJenis,
        ]);
    }

    public function pesananIndex(Request $request)
    {
        $statusId = $request->integer('status');
        $query = Pesanan::with(['user', 'status', 'items'])->latest('id');

        if ($statusId > 0) {
            $query->where('status_pesanan_id', $statusId);
        }

        return view('operasional.pesanan', [
            'area' => $this->area($request),
            'pesananList' => $query->paginate(20)->withQueryString(),
            'statusList' => StatusPesanan::orderBy('urutan')->orderBy('id')->get(),
            'filterStatus' => $statusId,
        ]);
    }

    public function prosesPesanan(Pesanan $pesanan)
    {
        if ($pesanan->status_pesanan_id !== StatusPesanan::LUNAS) {
            return back()->with('error', 'Pesanan hanya dapat diproses setelah berstatus Lunas (BR-09).');
        }

        $pesanan->update(['status_pesanan_id' => StatusPesanan::DIPROSES]);

        return back()->with('success', "Pesanan {$pesanan->nomor_pesanan} kini berstatus Diproses.");
    }

    public function kirimPesanan(Request $request, Pesanan $pesanan)
    {
        $data = $request->validate([
            'nomor_resi' => ['required', 'string', 'max:80'],
        ]);

        if ($pesanan->status_pesanan_id !== StatusPesanan::DIPROSES) {
            return back()->with('error', 'Pesanan harus berstatus Diproses sebelum dikirim.');
        }

        $pesanan->update([
            'status_pesanan_id' => StatusPesanan::DIKIRIM,
            'nomor_resi' => trim($data['nomor_resi']),
            'dikirim_at' => now(),
        ]);

        return back()->with('success', "Pesanan {$pesanan->nomor_pesanan} ditandai Dikirim.");
    }

    public function produkIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Produk::with(['seri', 'jenis', 'statusKesiapan'])
            ->orderBy('seri_id')
            ->orderBy('nama_model');

        if ($q !== '') {
            $query->where('nama_lengkap', 'like', "%{$q}%");
        }

        return view('operasional.produk', [
            'area' => $this->area($request),
            'produkList' => $query->paginate(25)->withQueryString(),
            'kesiapanList' => StatusKesiapan::orderBy('id')->get(),
            'q' => $q,
        ]);
    }

    public function updateProduk(Request $request, Produk $produk)
    {
        $data = $request->validate([
            'harga' => ['required', 'integer', 'min:0'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'status_kesiapan_id' => ['required', 'exists:ref_status_kesiapan,id'],
            'jenis_stok' => ['required', 'in:Reguler,Stok Lama'],
            'populer' => ['nullable', 'boolean'],
        ]);

        $produk->update([
            'harga' => $data['harga'],
            'stok' => $data['stok'],
            'status_kesiapan_id' => $data['status_kesiapan_id'],
            'jenis_stok' => $data['jenis_stok'],
            'populer' => (bool) ($data['populer'] ?? false),
        ]);

        return back()->with('success', "Produk {$produk->nama_lengkap} berhasil diperbarui.");
    }

    public function paketIndex(Request $request)
    {
        return view('operasional.paket', [
            'area' => $this->area($request),
            'paketList' => Paket::with(['items.produk.seri', 'items.produk.jenis'])->latest('id')->get(),
            'semuaProduk' => Produk::with('seri')->orderBy('nama_lengkap')->get(['id', 'seri_id', 'nama_lengkap', 'harga', 'stok', 'jenis_stok']),
        ]);
    }

    public function storePaket(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'persen_diskon' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'harga_paket' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $base = Str::slug($data['nama']) ?: 'paket';
        $slug = $base;
        $i = 2;
        while (Paket::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        Paket::create([
            'slug' => $slug,
            'nama' => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'persen_diskon' => $data['persen_diskon'] ?? 0,
            'harga_paket' => $data['harga_paket'] ?? null,
            'aktif' => (bool) ($data['aktif'] ?? true),
        ]);

        return back()->with('success', "Paket \"{$data['nama']}\" dibuat. Tambahkan produk stok baru & stok lama di bawah.");
    }

    public function updatePaket(Request $request, Paket $paket)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'persen_diskon' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'harga_paket' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $paket->update([
            'nama' => $data['nama'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'persen_diskon' => $data['persen_diskon'] ?? 0,
            'harga_paket' => $data['harga_paket'] ?? null,
            'aktif' => (bool) ($data['aktif'] ?? false),
        ]);

        return back()->with('success', "Pengaturan paket \"{$paket->nama}\" diperbarui.");
    }

    public function destroyPaket(Paket $paket)
    {
        $nama = $paket->nama;
        $paket->delete();

        return back()->with('success', "Paket \"{$nama}\" dihapus.");
    }

    public function tambahItemPaket(Request $request, Paket $paket)
    {
        $data = $request->validate([
            'produk_id' => ['required', 'exists:produk,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
            'peran' => ['required', 'in:'.PaketItem::PERAN_STOK_BARU.','.PaketItem::PERAN_STOK_LAMA],
        ]);

        PaketItem::updateOrCreate(
            ['paket_id' => $paket->id, 'produk_id' => $data['produk_id']],
            ['qty' => $data['qty'], 'peran' => $data['peran']]
        );

        return back()->with('success', "Produk ditambahkan ke paket \"{$paket->nama}\".");
    }

    public function hapusItemPaket(Paket $paket, PaketItem $item)
    {
        abort_unless($item->paket_id === $paket->id, 404);
        $item->delete();

        return back()->with('success', "Produk dihapus dari paket \"{$paket->nama}\".");
    }

    public function akunIndex(Request $request)
    {
        return view('operasional.staff', [
            'area' => $this->area($request),
            'akunList' => User::orderByRaw("FIELD(role, 'admin', 'staff', 'customer')")->orderBy('id')->get(),
        ]);
    }

    public function buatAkun(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:'.User::STAFF.','.User::CUSTOMER.','.User::ADMIN],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ]);

        return back()->with('success', "Akun {$data['role']} berhasil dibuat.");
    }

    public function laporanIndex(Request $request)
    {
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $tipe = $request->query('tipe');
        $jenisId = $request->integer('jenis_id');

        $query = Pesanan::with(['user', 'status', 'items.produk'])
            ->whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->latest('id');

        if ($dari) {
            $query->whereDate('created_at', '>=', $dari);
        }
        if ($sampai) {
            $query->whereDate('created_at', '<=', $sampai);
        }
        if ($tipe === 'paket') {
            $query->whereHas('items', fn ($q) => $q->where('is_paket_sale', true));
        } elseif ($tipe === 'satuan') {
            $query->whereHas('items', fn ($q) => $q->where('is_paket_sale', false));
        }
        if ($jenisId > 0) {
            $query->whereHas('items.produk', fn ($q) => $q->where('jenis_id', $jenisId));
        }

        $rows = $query->get();

        if ($request->query('export') === 'csv') {
            return $this->eksporCsv($rows);
        }

        return view('operasional.laporan', [
            'area' => $this->area($request),
            'rows' => $rows,
            'jenisList' => Jenis::orderBy('nama')->get(),
            'filters' => compact('dari', 'sampai', 'tipe', 'jenisId'),
        ]);
    }

    private function eksporCsv($rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Pesanan', 'Tanggal', 'Customer', 'Status', 'Subtotal', 'Potongan', 'Total']);
            foreach ($rows as $o) {
                fputcsv($out, [
                    $o->nomor_pesanan,
                    $o->created_at?->format('Y-m-d H:i'),
                    $o->user?->name ?? $o->nama_penerima,
                    $o->status?->nama,
                    $o->subtotal,
                    $o->nominal_diskon,
                    $o->total,
                ]);
            }
            fclose($out);
        }, 'laporan-penjualan-rbw.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function area(Request $request): string
    {
        return str_starts_with($request->path(), 'admin') ? 'admin' : 'staff';
    }
}
