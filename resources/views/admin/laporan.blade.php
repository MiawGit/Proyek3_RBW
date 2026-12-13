@extends('layouts.admin')

@section('title', 'Laporan Penjualan')
@section('page-title', 'Laporan Penjualan')

@section('content')
<div class="stat-grid">
    <div class="stat-card highlight">
        <div class="stat-label">Total Pendapatan</div>
        <div class="stat-value">Rp{{ number_format($pendapatan, 0, ',', '.') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Produk Terjual</div>
        <div class="stat-value">{{ number_format($jumlahTerjual) }} pcs</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h3>Penjualan per Hari</h3></div>
        <table class="table">
            <thead>
                <tr><th>Tanggal</th><th>Pesanan</th><th>Total</th></tr>
            </thead>
            <tbody>
                @forelse($penjualanPerHari as $row)
                    <tr>
                        <td>{{ date('d/m/Y', strtotime($row->tanggal)) }}</td>
                        <td>{{ $row->jumlah_pesanan }}</td>
                        <td>Rp{{ number_format($row->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada data penjualan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-head"><h3>Produk Terlaris</h3></div>
        <table class="table">
            <thead>
                <tr><th>Produk</th><th>Terjual</th><th>Omzet</th></tr>
            </thead>
            <tbody>
                @forelse($produkTerlaris as $item)
                    <tr>
                        <td>{{ $item->produk?->nama_model ?? '—' }}</td>
                        <td>{{ $item->total_qty }} pcs</td>
                        <td>Rp{{ number_format($item->total_omzet, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
