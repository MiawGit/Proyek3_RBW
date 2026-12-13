<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Status pesanan yang dihitung sebagai penjualan:
    // 2 = Lunas, 3 = Diproses, 4 = Dikirim, 5 = Selesai.
    private const STATUS_TERJUAL = [2, 3, 4, 5];

    public function index()
    {
        $totalProduk = Produk::count();
        $totalPembeli = User::where('role', User::USER)->count();
        $totalPesanan = Pesanan::count();
        $pendapatan = (int) Pesanan::whereIn('status_pesanan_id', self::STATUS_TERJUAL)->sum('total_harga');

        $pesananTerbaru = Pesanan::with(['user', 'statusPesanan'])
            ->latest('id')
            ->take(8)
            ->get();

        $produkTerlaris = $this->produkTerlaris(5);

        return view('admin.dashboard', compact(
            'totalProduk',
            'totalPembeli',
            'totalPesanan',
            'pendapatan',
            'pesananTerbaru',
            'produkTerlaris'
        ));
    }

    public function laporan()
    {
        $pendapatan = (int) Pesanan::whereIn('status_pesanan_id', self::STATUS_TERJUAL)->sum('total_harga');

        $jumlahTerjual = (int) PesananItem::query()
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->whereIn('pesanan.status_pesanan_id', self::STATUS_TERJUAL)
            ->sum('pesanan_item.qty');

        $penjualanPerHari = Pesanan::query()
            ->whereIn('status_pesanan_id', self::STATUS_TERJUAL)
            ->whereNotNull('tanggal_pesanan')
            ->selectRaw('date(tanggal_pesanan) as tanggal, count(*) as jumlah_pesanan, sum(total_harga) as total')
            ->groupByRaw('date(tanggal_pesanan)')
            ->orderByDesc('tanggal')
            ->get();

        $produkTerlaris = $this->produkTerlaris(10);

        return view('admin.laporan', compact(
            'pendapatan',
            'jumlahTerjual',
            'penjualanPerHari',
            'produkTerlaris'
        ));
    }

    private function produkTerlaris(int $limit)
    {
        return PesananItem::query()
            ->select('produk_id', DB::raw('sum(qty) as total_qty'), DB::raw('sum(subtotal) as total_omzet'))
            ->whereHas('pesanan', function ($query) {
                $query->whereIn('status_pesanan_id', self::STATUS_TERJUAL);
            })
            ->with('produk')
            ->groupBy('produk_id')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->get();
    }
}
