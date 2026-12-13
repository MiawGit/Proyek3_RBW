@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Total Produk</div>
        <div class="stat-value">{{ number_format($totalProduk) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pembeli (user)</div>
        <div class="stat-value">{{ number_format($totalPembeli) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Pesanan</div>
        <div class="stat-value">{{ number_format($totalPesanan) }}</div>
    </div>
    <div class="stat-card highlight">
        <div class="stat-label">Pendapatan</div>
        <div class="stat-value">Rp{{ number_format($pendapatan, 0, ',', '.') }}</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <h3>Pesanan Terbaru</h3>
            <a class="link" href="{{ route('admin.laporan') }}">Lihat laporan &rarr;</a>
        </div>
        <table class="table">
            <thead>
                <tr><th>Kode</th><th>Pelanggan</th><th>Status</th><th>Total</th></tr>
            </thead>
            <tbody>
                @forelse($pesananTerbaru as $p)
                    <tr>
                        <td>{{ $p->kode }}</td>
                        <td>{{ $p->user?->name ?? 'Tamu' }}</td>
                        <td>
                            <span class="badge {{ $p->statusPesanan->nama === 'Selesai' ? 'ready' : 'pending' }}">
                                {{ $p->statusPesanan->nama }}
                            </span>
                        </td>
                        <td>Rp{{ number_format($p->total_harga, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada pesanan.</td></tr>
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
