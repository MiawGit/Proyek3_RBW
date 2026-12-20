@extends('operasional.layout')

@section('title', 'Ringkasan Admin')

@section('content')
<div class="admin-head">
    <div>
        <h1>Ringkasan Toko</h1>
        <p class="note">Selamat datang, {{ auth()->user()->name }}. Data di bawah dihitung dari pesanan yang sudah terbayar.</p>
    </div>
    <a class="btn btn-sm btn-solid" href="{{ route('admin.produk.create') }}">+ Tambah Produk</a>
</div>

<div class="kpis">
    <div class="kpi">
        <small>Pendapatan (pesanan terbayar)</small>
        <b>{{ \App\Models\Produk::rupiah($pendapatan) }}</b>
    </div>
    <div class="kpi">
        <small>Pesanan terbayar</small>
        <b>{{ $jumlahPesananLunas }}</b>
        <a href="{{ route('admin.pesanan') }}">Lihat pesanan masuk &rarr;</a>
    </div>
    <div class="kpi">
        <small>Item terjual</small>
        <b>{{ $itemTerjual }} pcs</b>
    </div>
    <div class="kpi">
        <small>Menunggu pembayaran</small>
        <b>{{ $pesananMenunggu }}</b>
    </div>
    <div class="kpi">
        <small>Total produk / customer</small>
        <b>{{ $totalProduk }} / {{ $totalCustomer }}</b>
    </div>
    <div class="kpi">
        <small>Stok siap dijual / stok lama</small>
        <b>{{ $stokSiap }} / {{ $stokLama }} pcs</b>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title">Penjualan per Kategori Produk</h2>
        @if($penjualanPerJenis->isEmpty())
            <p class="note">Belum ada penjualan terbayar.</p>
        @else
            @php($maks = max(1, (int) $penjualanPerJenis->max('omzet')))
            @foreach($penjualanPerJenis as $row)
                <div class="bar-row">
                    <span class="bar-label">{{ $row->jenis }}</span>
                    <div class="bar-track"><div class="bar-fill" style="width:{{ ($row->omzet / $maks) * 100 }}%"></div></div>
                    <strong class="bar-value">{{ \App\Models\Produk::rupiah((int) $row->omzet) }}</strong>
                </div>
            @endforeach
        @endif
    </div>

    <div class="panel">
        <h2 class="panel-title">Produk Terlaris</h2>
        @if($produkTerlaris->isEmpty())
            <p class="note">Belum ada produk terjual.</p>
        @else
            <div class="tblwrap" style="border:0">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="r">Terjual</th>
                            <th class="r">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($produkTerlaris as $row)
                            <tr>
                                <td>{{ $row->produk?->nama_lengkap ?? 'Produk dihapus' }}</td>
                                <td class="r">{{ (int) $row->total_qty }} pcs</td>
                                <td class="r">{{ \App\Models\Produk::rupiah((int) $row->total_omzet) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="panel" style="margin-top:18px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
        <h2 class="panel-title" style="margin:0">Pesanan Terbaru</h2>
        <a class="btn btn-sm btn-light" href="{{ route('admin.pesanan') }}">Semua pesanan</a>
    </div>
    <div class="tblwrap" style="border:0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Tanggal</th>
                    <th>Pembeli</th>
                    <th>Status Pembayaran</th>
                    <th class="r">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesananTerbaru as $o)
                    <tr>
                        <td><strong>{{ $o->nomor_pesanan }}</strong></td>
                        <td>{{ $o->created_at?->format('d M Y H:i') }}</td>
                        <td>
                            {{ $o->user?->name ?? $o->nama_penerima }}
                            <div class="note">{{ $o->user?->email }}</div>
                        </td>
                        <td>
                            <span class="badge {{ in_array($o->status_pesanan_id, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA]) ? 'danger' : ($o->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN ? 'pending' : 'ready') }}">
                                {{ $o->status?->nama }}
                            </span>
                        </td>
                        <td class="r">{{ \App\Models\Produk::rupiah($o->total) }}</td>
                        <td class="r"><a class="btn btn-sm btn-light" href="{{ route('admin.pesanan.show', $o) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="note">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
