<?php

namespace App\Http\Controllers;

use App\Models\Jenis;
use App\Models\Produk;
use App\Models\Seri;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'seriList' => Seri::withCount('produk')->orderBy('id')->get(),
            'jenisList' => Jenis::withCount('produk')->orderBy('id')->get(),
            'terbaru' => Produk::with(['seri', 'jenis'])->orderByDesc('id')->take(8)->get(),
        ]);
    }
}
