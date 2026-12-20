<?php

namespace App\Http\Controllers;

use App\Models\Jenis;
use App\Models\Motif;
use App\Models\Paket;
use App\Models\Produk;
use App\Models\Seri;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class KatalogController extends Controller
{
    private const URUTAN = [
        'default' => 'Urutan standar',
        'terbaru' => 'Terbaru',
        'termurah' => 'Harga: rendah ke tinggi',
        'termahal' => 'Harga: tinggi ke rendah',
    ];

    private const URUTAN_PAKET = [
        'default' => 'Urutan standar',
        'hemat' => 'Diskon terbesar',
        'termurah' => 'Harga: rendah ke tinggi',
        'termahal' => 'Harga: tinggi ke rendah',
        'terbaru' => 'Terbaru',
    ];

    private const PER_HALAMAN_PAKET = 12;

    /** Katalog: Paket Bundling (gabungan stok lama + stok baru) tampil paling atas, dilanjut katalog barang. */
    public function index(Request $request)
    {
        $data = $this->siapkan($request);
        $produk = $this->urutkan($this->cari($data['filters'])->reguler(), $data['filters']['urut'])
            ->paginate(12)->withQueryString();

        $semuaPaket = $produk->currentPage() === 1 && ! $this->adaFilterAktif($data['filters'])
            ? Paket::aktif()
                ->with(['items.produk.seri', 'items.produk.jenis', 'items.produk.motif'])
                ->orderBy('id')
                ->get()
                ->filter(fn (Paket $p) => $p->tersediaUntukCustomer())
                ->values()
            : collect();

        return view('produk.index', $data + [
            'produk' => $produk,
            'paketList' => $semuaPaket->take(4)->values(),
            'paketTotal' => Paket::aktif()->count(),
        ]);
    }

    /** Halaman khusus semua paket bundling (pengganti daftar panjang di katalog). */
    public function paket(Request $request)
    {
        $seriList = Seri::orderBy('id')->get();
        $seriId = $this->cariId($seriList, $request->query('seri'));
        $q = trim($this->teks($request->query('q')));
        $urut = $this->teks($request->query('urut'));
        $urut = array_key_exists($urut, self::URUTAN_PAKET) ? $urut : 'default';

        $query = Paket::aktif()
            ->with(['items.produk.seri', 'items.produk.jenis', 'items.produk.motif']);

        if ($seriId !== null) {
            $query->whereHas('items.produk', fn (Builder $w) => $w->where('seri_id', $seriId));
        }

        if ($q !== '') {
            $query->where(fn (Builder $w) => $w->where('nama', 'like', "%{$q}%")
                ->orWhere('deskripsi', 'like', "%{$q}%")
                ->orWhereHas('items.produk', fn (Builder $p) => $p->where('nama_lengkap', 'like', "%{$q}%")));
        }

        $paketAll = $query->get();

        $paketAll = match ($urut) {
            'hemat' => $paketAll->sort(fn (Paket $a, Paket $b) => [$b->persen_hemat, $b->nominal_diskon] <=> [$a->persen_hemat, $a->nominal_diskon]),
            'termurah' => $paketAll->sortBy(fn (Paket $p) => $p->harga_jual),
            'termahal' => $paketAll->sortByDesc(fn (Paket $p) => $p->harga_jual),
            'terbaru' => $paketAll->sortByDesc('id'),
            default => $paketAll->sortBy('id'),
        };

        $paketAll = $paketAll->values();
        $total = $paketAll->count();
        $halamanTerakhir = max(1, (int) ceil($total / self::PER_HALAMAN_PAKET));

        $pageQuery = $request->query('page');
        $halamanDiminta = is_scalar($pageQuery) && ctype_digit((string) $pageQuery)
            ? max(1, (int) $pageQuery)
            : 1;
        $halaman = min($halamanDiminta, $halamanTerakhir);

        // URL halaman tidak valid / di luar jangkauan / ?page=1 diarahkan ke URL kanonik.
        if ($request->query->has('page') && ($halamanDiminta !== $halaman || $halaman === 1)) {
            $params = array_filter([
                'q' => $q !== '' ? $q : null,
                'seri' => $seriId,
                'urut' => $urut !== 'default' ? $urut : null,
            ], fn ($nilai) => $nilai !== null);

            if ($halaman > 1) {
                $params['page'] = $halaman;
            }

            return redirect()->route('paket.index', $params);
        }

        $paketList = new LengthAwarePaginator(
            $paketAll->forPage($halaman, self::PER_HALAMAN_PAKET)->values(),
            $total,
            self::PER_HALAMAN_PAKET,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('paket.index', [
            'paketList' => $paketList,
            'paketTotal' => $paketAll->count(),
            'seriList' => $seriList,
            'urutanList' => self::URUTAN_PAKET,
            'filters' => [
                'seri' => $seriId,
                'q' => $q,
                'urut' => $urut,
            ],
            'adaFilter' => $seriId !== null || $q !== '' || $urut !== 'default',
        ]);
    }

    public function show(Produk $produk)
    {
        abort_unless(Produk::tampil()->whereKey($produk->id)->exists(), 404);

        $produk->load(['seri', 'jenis', 'motif', 'bahanUtama', 'bahanKombinasi', 'statusKesiapan']);

        $pelengkap = Produk::tampil()
            ->reguler()
            ->with(['seri', 'jenis', 'motif'])
            ->whereKeyNot($produk->id)
            ->where('seri_id', $produk->seri_id)
            ->orderBy('id')
            ->take(4)
            ->get();

        return view('produk.show', [
            'produk' => $produk,
            'pelengkap' => $pelengkap,
        ]);
    }

    private function siapkan(Request $request): array
    {
        $hitung = fn ($q) => $q->tampil()->reguler();

        $seriList = Seri::withCount(['produk' => $hitung])->orderBy('id')->get();
        $jenisList = Jenis::withCount(['produk' => $hitung])->orderBy('id')->get();
        $motifList = Motif::orderBy('id')->get();
        $urut = $this->teks($request->query('urut'));

        return [
            'filters' => [
                'seri' => $this->cariId($seriList, $request->query('seri')),
                'jenis' => $this->cariId($jenisList, $request->query('jenis')),
                'motif' => $this->cariId($motifList, $request->query('motif')),
                'q' => trim($this->teks($request->query('q'))),
                'min' => $this->angka($request->query('min')),
                'max' => $this->angka($request->query('max')),
                'urut' => array_key_exists($urut, self::URUTAN) ? $urut : 'default',
            ],
            'seriList' => $seriList,
            'jenisList' => $jenisList,
            'motifList' => $motifList,
            'urutanList' => self::URUTAN,
        ];
    }

    private function adaFilterAktif(array $f): bool
    {
        return $f['seri'] !== null
            || $f['jenis'] !== null
            || $f['motif'] !== null
            || $f['q'] !== ''
            || $f['min'] !== null
            || $f['max'] !== null;
    }

    private function cari(array $f): Builder
    {
        $query = Produk::tampil()->with(['seri', 'jenis', 'motif']);

        foreach (['seri', 'jenis', 'motif'] as $kolom) {
            if ($f[$kolom] !== null) {
                $query->where("{$kolom}_id", $f[$kolom]);
            }
        }

        if ($q = $f['q']) {
            $query->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$q}%")
                ->orWhere('nama_model', 'like', "%{$q}%")
                ->orWhere('slug', 'like', "%{$q}%"));
        }

        if ($f['min'] !== null) {
            $query->where('harga', '>=', $f['min']);
        }

        if ($f['max'] !== null) {
            $query->where('harga', '<=', $f['max']);
        }

        return $query;
    }

    private function urutkan(Builder $query, string $urut): Builder
    {
        match ($urut) {
            'terbaru' => $query->orderByDesc('id'),
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default => $query->orderBy('seri_id')->orderBy('nama_model'),
        };

        return $query->orderBy('id');
    }

    private function teks(mixed $nilai): string
    {
        return is_string($nilai) ? $nilai : '';
    }

    private function angka(mixed $nilai): ?int
    {
        $nilai = $this->teks($nilai);

        return ctype_digit($nilai) ? (int) $nilai : null;
    }

    private function cariId($daftar, mixed $nilai): ?int
    {
        $nilai = $this->teks($nilai);

        if ($nilai === '') {
            return null;
        }

        if (ctype_digit($nilai)) {
            return (int) $nilai;
        }

        return $daftar->first(fn ($item) => Str::slug($item->nama) === Str::slug($nilai))?->id ?? 0;
    }
}
