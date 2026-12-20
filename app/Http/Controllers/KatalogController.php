<?php

namespace App\Http\Controllers;

use App\Models\Jenis;
use App\Models\Motif;
use App\Models\Produk;
use App\Models\Seri;
use App\Models\TokoProduk;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::with(['seri', 'jenis', 'motif']);

        if ($seri = $request->query('seri')) {
            $query->where('seri_id', $seri);
        }

        if ($jenis = $request->query('jenis')) {
            $query->where('jenis_id', $jenis);
        }

        if ($motif = $request->query('motif')) {
            $query->where('motif_id', $motif);
        }

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('nama_model', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        $produk = $query->orderBy('seri_id')->orderBy('nama_model')->paginate(12)->withQueryString();

        return view('produk.index', [
            'produk' => $produk,
            'seriList' => Seri::orderBy('id')->get(),
            'jenisList' => Jenis::orderBy('id')->get(),
            'motifList' => Motif::orderBy('id')->get(),
            'filters' => $request->only(['seri', 'jenis', 'motif', 'q']),
        ]);
    }

    public function show(Produk $produk)
    {
        $produk->load(['seri', 'jenis', 'motif', 'bahanUtama', 'bahanKombinasi', 'statusKesiapan']);

        return view('produk.show', [
            'produk' => $produk,
            'tokoProduk' => TokoProduk::where('slug', $produk->slug)->first(),
        ]);
    }
}
