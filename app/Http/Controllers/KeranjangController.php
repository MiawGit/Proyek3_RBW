<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\Produk;
use App\Services\KeranjangService;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function index(KeranjangService $keranjang)
    {
        return view('keranjang.index', [
            'ringkasan' => $keranjang->ringkasan(),
        ]);
    }

    public function tambah(Request $request, Produk $produk, KeranjangService $keranjang)
    {
        $qty = max(1, min(99, $request->integer('qty', 1)));
        $hasil = $keranjang->tambahProduk($produk, $qty);

        return $this->respon($request, $hasil, $keranjang);
    }

    public function ubah(Request $request, Produk $produk, KeranjangService $keranjang)
    {
        $qty = $request->integer('qty', 1);
        $hasil = $keranjang->setJumlahProduk($produk, $qty);

        return $this->respon($request, $hasil, $keranjang);
    }

    public function hapus(Request $request, Produk $produk, KeranjangService $keranjang)
    {
        $keranjang->hapusProduk($produk->id);

        return $this->respon($request, [
            'ok' => true,
            'pesan' => "{$produk->nama_lengkap} dihapus dari keranjang.",
        ], $keranjang);
    }

    public function tambahPaket(Request $request, Paket $paket, KeranjangService $keranjang)
    {
        $qty = max(1, min(99, $request->integer('qty', 1)));
        $hasil = $keranjang->tambahPaket($paket, $qty);

        return $this->respon($request, $hasil, $keranjang);
    }

    public function ubahPaket(Request $request, Paket $paket, KeranjangService $keranjang)
    {
        $qty = $request->integer('qty', 1);
        $hasil = $keranjang->setJumlahPaket($paket, $qty);

        return $this->respon($request, $hasil, $keranjang);
    }

    public function hapusPaket(Request $request, Paket $paket, KeranjangService $keranjang)
    {
        $keranjang->hapusPaket($paket->id);

        return $this->respon($request, [
            'ok' => true,
            'pesan' => "{$paket->nama} dihapus dari keranjang.",
        ], $keranjang);
    }

    public function kosongkan(Request $request, KeranjangService $keranjang)
    {
        $keranjang->kosongkan();

        return $this->respon($request, [
            'ok' => true,
            'pesan' => 'Keranjang dikosongkan.',
        ], $keranjang);
    }

    private function respon(Request $request, array $hasil, KeranjangService $keranjang)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $hasil['ok'],
                'pesan' => $hasil['pesan'],
                'keranjang' => $keranjang->payloadJson(),
            ], $hasil['ok'] ? 200 : 422);
        }

        return back()->with($hasil['ok'] ? 'success' : 'error', $hasil['pesan']);
    }
}
