<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Jenis;
use App\Models\Motif;
use App\Models\Paket;
use App\Models\PaketItem;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Models\Seri;
use App\Models\StatusKesiapan;
use App\Models\StatusPesanan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OperasionalController extends Controller
{
    /* =========================================================
     * RINGKASAN / DASHBOARD ADMIN
     * ========================================================= */
    public function ringkasan(Request $request)
    {
        $terbayar = Pesanan::whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR);
        $pendapatan = (int) (clone $terbayar)->sum('total');
        $jumlahPesananLunas = (clone $terbayar)->count();

        $itemTerjual = (int) DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->sum('pesanan_item.qty');

        $totalProduk = Produk::count();
        $totalCustomer = User::where('role', User::USER)->count();
        $stokSiap = (int) Produk::where('status_kesiapan_id', 4)->whereNotNull('stok')->sum('stok');
        $stokLama = (int) Produk::where('jenis_stok', Produk::STOK_LAMA)->whereNotNull('stok')->sum('stok');
        $jumlahPaketAktif = Paket::where('aktif', true)->count();
        $pesananMenunggu = Pesanan::where('status_pesanan_id', StatusPesanan::MENUNGGU_PEMBAYARAN)->count();

        $penjualanPerJenis = DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->join('produk', 'produk.id', '=', 'pesanan_item.produk_id')
            ->join('ref_jenis', 'ref_jenis.id', '=', 'produk.jenis_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->groupBy('ref_jenis.nama')
            ->selectRaw('ref_jenis.nama as jenis, SUM(pesanan_item.subtotal) as omzet')
            ->orderByDesc('omzet')
            ->get();

        $produkTerlaris = PesananItem::query()
            ->select('produk_id', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(subtotal) as total_omzet'))
            ->whereHas('pesanan', fn ($q) => $q->whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR))
            ->with('produk')
            ->groupBy('produk_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $pesananTerbaru = Pesanan::with(['user', 'status'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('operasional.ringkasan', compact(
            'pendapatan',
            'jumlahPesananLunas',
            'itemTerjual',
            'totalProduk',
            'totalCustomer',
            'stokSiap',
            'stokLama',
            'jumlahPaketAktif',
            'pesananMenunggu',
            'penjualanPerJenis',
            'produkTerlaris',
            'pesananTerbaru',
        ));
    }

    /* =========================================================
     * PRODUK & STOK
     * ========================================================= */
    public function produkIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $seriId = $request->integer('seri');
        $jenisId = $request->integer('jenis');

        $query = Produk::with(['seri', 'jenis', 'statusKesiapan'])
            ->orderBy('seri_id')
            ->orderBy('nama_model');

        if ($q !== '') {
            $query->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$q}%")
                ->orWhere('nama_model', 'like', "%{$q}%")
                ->orWhere('slug', 'like', "%{$q}%"));
        }
        if ($seriId > 0) {
            $query->where('seri_id', $seriId);
        }
        if ($jenisId > 0) {
            $query->where('jenis_id', $jenisId);
        }

        return view('operasional.produk', [
            'produkList' => $query->paginate(25)->withQueryString(),
            'kesiapanList' => StatusKesiapan::orderBy('id')->get(),
            'seriList' => Seri::orderBy('id')->get(),
            'jenisList' => Jenis::orderBy('id')->get(),
            'q' => $q,
            'filterSeri' => $seriId,
            'filterJenis' => $jenisId,
        ]);
    }

    public function produkCreate()
    {
        return view('operasional.produk-form', $this->formOptions() + [
            'produk' => new Produk(),
            'judul' => 'Tambah Produk Baru',
            'aksi' => route('admin.produk.store'),
            'metode' => 'POST',
        ]);
    }

    public function produkEdit(Produk $produk)
    {
        $produk->load('paketItems.paket');

        return view('operasional.produk-form', $this->formOptions() + [
            'produk' => $produk,
            'judul' => 'Ubah Produk',
            'aksi' => route('admin.produk.update', $produk),
            'metode' => 'PATCH',
        ]);
    }

    public function produkStore(Request $request)
    {
        $data = $this->validasiProduk($request);
        $data['slug'] = $this->buatSlug($data['nama_lengkap']);
        $data['populer'] = (bool) ($data['populer'] ?? false);

        $produk = Produk::create($data);
        $this->simpanFoto($request, $produk);

        $pesan = "Produk \"{$produk->nama_lengkap}\" berhasil ditambahkan.";

        // Fitur tambahan: sekaligus masukkan produk baru ke paket/katalog yang sudah ada.
        if ($request->filled('paket_id')) {
            $paket = Paket::find($request->integer('paket_id'));
            if ($paket) {
                PaketItem::updateOrCreate(
                    ['paket_id' => $paket->id, 'produk_id' => $produk->id],
                    [
                        'qty' => max(1, $request->integer('paket_qty', 1)),
                        'peran' => $request->input('paket_peran', PaketItem::PERAN_STOK_BARU),
                    ]
                );
                $pesan .= " Produk juga dimasukkan ke paket \"{$paket->nama}\".";
            }
        }

        return redirect()->route('admin.produk')->with('success', $pesan);
    }

    public function updateProduk(Request $request, Produk $produk)
    {
        // Form lengkap (halaman ubah produk) mengirim nama_lengkap.
        if ($request->has('nama_lengkap')) {
            $slugLama = $produk->slug;
            $data = $this->validasiProduk($request);
            $data['populer'] = (bool) ($data['populer'] ?? false);

            if ($produk->nama_lengkap !== $data['nama_lengkap']) {
                $data['slug'] = $this->buatSlug($data['nama_lengkap'], $produk->id);
            }

            $produk->update($data);
            $this->simpanFoto($request, $produk, $slugLama);

            return redirect()->route('admin.produk')->with('success', "Produk {$produk->nama_lengkap} berhasil diperbarui.");
        }

        // Form cepat dari tabel produk (harga, stok, kesiapan, jenis stok, populer).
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

    public function produkDestroy(Produk $produk)
    {
        if (PesananItem::where('produk_id', $produk->id)->exists()) {
            return back()->with('error', 'Produk tidak bisa dihapus karena sudah tercatat pada pesanan. Nonaktifkan stoknya saja.');
        }

        $nama = $produk->nama_lengkap;
        $slug = $produk->slug;
        $produk->delete();
        $this->hapusFoto($slug);

        return back()->with('success', "Produk \"{$nama}\" dihapus.");
    }

    private function validasiProduk(Request $request): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:200'],
            'nama_model' => ['nullable', 'string', 'max:80'],
            'motif_id' => ['nullable', 'integer', 'exists:ref_motif,id'],
            'jenis_id' => ['required', 'integer', 'exists:ref_jenis,id'],
            'seri_id' => ['required', 'integer', 'exists:ref_seri,id'],
            'bahan_utama_id' => ['nullable', 'integer', 'exists:ref_bahan,id'],
            'bahan_kombinasi_id' => ['nullable', 'integer', 'exists:ref_bahan,id'],
            'ukuran' => ['nullable', 'string', 'max:12'],
            'harga' => ['required', 'integer', 'min:0'],
            'harga_maks' => ['nullable', 'integer', 'min:0'],
            'berat_g' => ['nullable', 'integer', 'min:0'],
            'lingkar_badan_cm' => ['nullable', 'numeric', 'min:0'],
            'panjang_baju_cm' => ['nullable', 'numeric', 'min:0'],
            'lingkar_lengan_cm' => ['nullable', 'numeric', 'min:0'],
            'lingkar_ketiak_cm' => ['nullable', 'numeric', 'min:0'],
            'panjang_lengan_cm' => ['nullable', 'numeric', 'min:0'],
            'panjang_samping_cm' => ['nullable', 'numeric', 'min:0'],
            'lingkar_pinggang_cm' => ['nullable', 'numeric', 'min:0'],
            'panjang_rok_cm' => ['nullable', 'numeric', 'min:0'],
            'panjang_scarf_cm' => ['nullable', 'numeric', 'min:0'],
            'jenis_stok' => ['nullable', 'in:Reguler,Stok Lama'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'status_kesiapan_id' => ['required', 'integer', 'exists:ref_status_kesiapan,id'],
            'url_sumber' => ['nullable', 'string', 'max:255'],
            'catatan_data' => ['nullable', 'string', 'max:255'],
            'populer' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'paket_id' => ['nullable', 'integer', 'exists:paket,id'],
            'paket_qty' => ['nullable', 'integer', 'min:1', 'max:20'],
            'paket_peran' => ['nullable', Rule::in([PaketItem::PERAN_STOK_BARU, PaketItem::PERAN_STOK_LAMA])],
        ]);
    }

    private function formOptions(): array
    {
        return [
            'seriList' => Seri::orderBy('id')->get(),
            'jenisList' => Jenis::orderBy('id')->get(),
            'motifList' => Motif::orderBy('id')->get(),
            'bahanList' => Bahan::orderBy('id')->get(),
            'statusKesiapanList' => StatusKesiapan::orderBy('id')->get(),
            'paketList' => Paket::withCount('items')->orderBy('nama')->get(),
        ];
    }

    private function buatSlug(string $nama, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($nama) ?: 'produk';
        $slug = $dasar;
        $i = 1;

        while (Produk::where('slug', $slug)
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->exists()) {
            $slug = $dasar.'-'.($i++);
        }

        return $slug;
    }

    private function simpanFoto(Request $request, Produk $produk, ?string $slugLama = null): void
    {
        $folder = public_path('images/produk');
        if (! is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }

        if ($request->hasFile('foto')) {
            if ($slugLama) {
                $this->hapusFoto($slugLama);
            }

            $ekstensi = strtolower($request->file('foto')->getClientOriginalExtension() ?: 'jpg');
            $ekstensi = $ekstensi === 'jpeg' ? 'jpg' : $ekstensi;
            $request->file('foto')->move($folder, "{$produk->slug}.{$ekstensi}");

            return;
        }

        // Nama produk berubah → slug berubah → pindahkan nama berkas foto lama.
        if ($slugLama && $slugLama !== $produk->slug) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $lama = "{$folder}/{$slugLama}.{$ext}";
                if (is_file($lama)) {
                    @rename($lama, "{$folder}/{$produk->slug}.{$ext}");
                    break;
                }
            }
        }
    }

    private function hapusFoto(string $slug): void
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $berkas = public_path("images/produk/{$slug}.{$ext}");
            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }
    }

    /* =========================================================
     * KATEGORI (JENIS) & KOLEKSI (SERI)
     * ========================================================= */
    public function kategoriIndex()
    {
        return view('operasional.kategori', [
            'jenisList' => Jenis::withCount('produk')->orderBy('id')->get(),
            'seriList' => Seri::withCount('produk')->orderBy('id')->get(),
        ]);
    }

    public function jenisStore(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60', 'unique:ref_jenis,nama'],
        ]);

        Jenis::create($data);

        return back()->with('success', "Kategori \"{$data['nama']}\" ditambahkan.");
    }

    public function jenisDestroy(Jenis $jenis)
    {
        if ($jenis->produk()->exists()) {
            return back()->with('error', "Kategori \"{$jenis->nama}\" masih dipakai produk dan tidak bisa dihapus.");
        }

        $nama = $jenis->nama;
        $jenis->delete();

        return back()->with('success', "Kategori \"{$nama}\" dihapus.");
    }

    public function seriStore(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60', 'unique:ref_seri,nama'],
        ]);

        Seri::create($data);

        return back()->with('success', "Koleksi \"{$data['nama']}\" ditambahkan.");
    }

    public function seriDestroy(Seri $seri)
    {
        if ($seri->produk()->exists()) {
            return back()->with('error', "Koleksi \"{$seri->nama}\" masih dipakai produk dan tidak bisa dihapus.");
        }

        $nama = $seri->nama;
        $seri->delete();

        return back()->with('success', "Koleksi \"{$nama}\" dihapus.");
    }

    /* =========================================================
     * PAKET & DISKON
     * ========================================================= */
    public function paketIndex()
    {
        return view('operasional.paket', [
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

        return back()->with('success', "Paket \"{$data['nama']}\" dibuat. Tambahkan produk di bawahnya.");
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

    /* =========================================================
     * PESANAN MASUK / DAFTAR PEMBELIAN
     * ========================================================= */
    public function pesananIndex(Request $request)
    {
        $statusId = $request->integer('status');
        $q = trim((string) $request->query('q', ''));

        $query = Pesanan::with(['user', 'status', 'items'])->latest('id');

        if ($statusId > 0) {
            $query->where('status_pesanan_id', $statusId);
        }
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('nomor_pesanan', 'like', "%{$q}%")
                ->orWhere('nama_penerima', 'like', "%{$q}%")
                ->orWhere('no_telepon', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")));
        }

        return view('operasional.pesanan', [
            'pesananList' => $query->paginate(20)->withQueryString(),
            'statusList' => StatusPesanan::orderBy('urutan')->orderBy('id')->get(),
            'filterStatus' => $statusId,
            'q' => $q,
        ]);
    }

    public function pesananShow(Pesanan $pesanan)
    {
        $pesanan->load(['user', 'status', 'items.produk', 'items.paket']);

        return view('operasional.pesanan-detail', [
            'pesanan' => $pesanan,
        ]);
    }

    public function prosesPesanan(Pesanan $pesanan)
    {
        if ($pesanan->status_pesanan_id !== StatusPesanan::LUNAS) {
            return back()->with('error', 'Pesanan hanya dapat diproses setelah berstatus Lunas.');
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

    /* =========================================================
     * AKUN PENGGUNA (CUSTOMER & ADMIN)
     * ========================================================= */
    public function akunIndex()
    {
        return view('operasional.akun', [
            'akunList' => User::withCount('pesanan')
                ->orderBy('role')
                ->orderBy('id')
                ->get(),
            'daftarRole' => User::DAFTAR_ROLE,
        ]);
    }

    public function buatAkun(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([User::USER, User::ADMIN])],
        ]);

        User::create($data);

        return back()->with('success', "Akun {$data['role']} berhasil dibuat.");
    }

    public function updateRoleAkun(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([User::USER, User::ADMIN])],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== User::ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun sendiri.');
        }

        $user->update(['role' => $data['role']]);

        return back()->with('success', "Role {$user->name} diubah menjadi {$user->labelRole()}.");
    }

    public function hapusAkun(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->pesanan()->exists()) {
            return back()->with('error', 'Akun ini memiliki riwayat pesanan sehingga tidak bisa dihapus.');
        }

        $nama = $user->name;
        $user->delete();

        return back()->with('success', "Akun \"{$nama}\" dihapus.");
    }

    /* =========================================================
     * LAPORAN PENJUALAN (PER PRODUK DALAM PERIODE)
     * ========================================================= */
    public function laporanIndex(Request $request)
    {
        $dari = $request->filled('dari')
            ? \Illuminate\Support\Carbon::parse($request->query('dari'))->startOfDay()
            : now()->startOfMonth();
        $sampai = $request->filled('sampai')
            ? \Illuminate\Support\Carbon::parse($request->query('sampai'))->endOfDay()
            : now()->endOfDay();
        $jenisId = $request->integer('jenis_id');

        if ($dari->greaterThan($sampai)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }

        $produkRows = $this->queryPenjualanProduk($dari, $sampai, $jenisId)->get();

        $ringkasan = DB::table('pesanan')
            ->whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->whereBetween('created_at', [$dari, $sampai])
            ->selectRaw('COUNT(*) as jumlah_pesanan, COALESCE(SUM(subtotal),0) as subtotal, COALESCE(SUM(nominal_diskon),0) as diskon, COALESCE(SUM(total),0) as pemasukan')
            ->first();

        $pesananRows = Pesanan::with(['user', 'status'])
            ->whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->whereBetween('created_at', [$dari, $sampai])
            ->latest('id')
            ->limit(100)
            ->get();

        $filters = [
            'dari' => $dari->format('Y-m-d'),
            'sampai' => $sampai->format('Y-m-d'),
            'jenis_id' => $jenisId,
        ];

        if ($request->query('export') === 'csv') {
            return $this->eksporLaporanProduk($produkRows, $ringkasan, $filters);
        }

        return view('operasional.laporan', [
            'produkRows' => $produkRows,
            'ringkasan' => $ringkasan,
            'pesananRows' => $pesananRows,
            'jenisList' => Jenis::orderBy('nama')->get(),
            'filters' => $filters,
        ]);
    }

    private function queryPenjualanProduk($dari, $sampai, int $jenisId)
    {
        $query = DB::table('pesanan_item')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->join('produk', 'produk.id', '=', 'pesanan_item.produk_id')
            ->leftJoin('ref_jenis', 'ref_jenis.id', '=', 'produk.jenis_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->whereBetween('pesanan.created_at', [$dari, $sampai]);

        if ($jenisId > 0) {
            $query->where('produk.jenis_id', $jenisId);
        }

        return $query
            ->groupBy('produk.id', 'produk.nama_lengkap', 'ref_jenis.nama')
            ->selectRaw('produk.id as produk_id, produk.nama_lengkap, COALESCE(ref_jenis.nama, "-") as jenis')
            ->selectRaw('SUM(pesanan_item.qty) as qty')
            ->selectRaw('SUM(pesanan_item.subtotal) as omzet')
            ->selectRaw('SUM(pesanan_item.subtotal * (pesanan.total / NULLIF(pesanan.subtotal, 0))) as pemasukan')
            ->orderByDesc('qty');
    }

    private function eksporLaporanProduk($produkRows, $ringkasan, array $filters)
    {
        $namaBerkas = "laporan-penjualan-{$filters['dari']}-sd-{$filters['sampai']}.csv";

        return response()->streamDownload(function () use ($produkRows, $ringkasan, $filters) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Laporan Penjualan Rumah Batik Wijaya']);
            fputcsv($out, ['Periode', $filters['dari'].' s/d '.$filters['sampai']]);
            fputcsv($out, ['Total Pesanan Terbayar', (int) ($ringkasan->jumlah_pesanan ?? 0)]);
            fputcsv($out, ['Total Item Terjual', (int) $produkRows->sum('qty')]);
            fputcsv($out, ['Total Pemasukan (Rp)', (int) ($ringkasan->pemasukan ?? 0)]);
            fputcsv($out, []);
            fputcsv($out, ['No', 'Produk', 'Kategori', 'Kuantitas Terjual', 'Omzet Sebelum Diskon (Rp)', 'Pemasukan Setelah Diskon (Rp)']);

            $no = 1;
            foreach ($produkRows as $row) {
                fputcsv($out, [
                    $no++,
                    $row->nama_lengkap,
                    $row->jenis,
                    (int) $row->qty,
                    (int) $row->omzet,
                    (int) round($row->pemasukan ?? 0),
                ]);
            }

            fclose($out);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
