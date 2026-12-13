<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Jenis;
use App\Models\Motif;
use App\Models\Produk;
use App\Models\Seri;
use App\Models\StatusKesiapan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::with(['seri', 'jenis', 'statusKesiapan']);

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('nama_model', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        if ($seri = $request->query('seri')) {
            $query->where('seri_id', $seri);
        }

        $produk = $query->orderBy('seri_id')->orderBy('nama_model')->paginate(15)->withQueryString();

        return view('admin.produk.index', [
            'produk' => $produk,
            'seriList' => Seri::orderBy('id')->get(),
            'filters' => $request->only(['q', 'seri']),
        ]);
    }

    public function create()
    {
        return view('admin.produk.create', $this->formOptions() + ['produk' => new Produk()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['slug'] = $this->makeSlug($data['nama_lengkap']);

        Produk::create($data);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Produk $produk)
    {
        return view('admin.produk.edit', $this->formOptions() + ['produk' => $produk]);
    }

    public function update(Request $request, Produk $produk)
    {
        $data = $this->validateData($request);

        // Buat slug baru hanya jika nama lengkap berubah.
        if ($produk->nama_lengkap !== $data['nama_lengkap']) {
            $data['slug'] = $this->makeSlug($data['nama_lengkap'], $produk->id);
        }

        $produk->update($data);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Produk $produk)
    {
        $produk->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    // Validasi data produk sesuai kolom tabel + data master.
    private function validateData(Request $request): array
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
            'jenis_stok' => ['nullable', 'string', 'max:12'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'status_kesiapan_id' => ['required', 'integer', 'exists:ref_status_kesiapan,id'],
            'url_sumber' => ['nullable', 'string', 'max:255'],
            'catatan_data' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // Opsi dropdown untuk form produk.
    private function formOptions(): array
    {
        return [
            'seriList' => Seri::orderBy('id')->get(),
            'jenisList' => Jenis::orderBy('id')->get(),
            'motifList' => Motif::orderBy('id')->get(),
            'bahanList' => Bahan::orderBy('id')->get(),
            'statusKesiapanList' => StatusKesiapan::orderBy('id')->get(),
        ];
    }

    // Slug unik dari nama lengkap (dengan suffix angka bila bentrok).
    private function makeSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'produk';
        $slug = $base;
        $i = 1;

        while (Produk::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.($i++);
        }

        return $slug;
    }
}
