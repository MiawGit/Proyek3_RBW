@extends('operasional.layout')

@section('title', 'Ringkasan Admin')

@section('content')
<h1 style="font-size:26px;margin-bottom:16px">Ringkasan Toko</h1>

<div class="kpis">
    <div class="kpi"><small>Pendapatan (pesanan lunas)</small><b>{{ \App\Models\Produk::rupiah($pendapatan) }}</b></div>
    <div class="kpi"><small>Pesanan terbayar</small><b>{{ $jumlahPesananLunas }}</b></div>
    <div class="kpi"><small>Item terjual</small><b>{{ $itemTerjual }} pcs</b></div>
    <div class="kpi"><small>Stok siap dijual / stok lama</small><b>{{ $stokSiap }} / {{ $stokLama }} pcs</b></div>
</div>

<div class="panel">
    <h2 style="font-size:18px;margin-bottom:12px">Penjualan per Jenis Produk</h2>
    @if($penjualanPerJenis->isEmpty())
        <p class="note">Belum ada penjualan terbayar.</p>
    @else
        @php($maks = max(1, (int) $penjualanPerJenis->max('omzet')))
        @foreach($penjualanPerJenis as $row)
            <div style="display:flex;align-items:center;gap:12px;margin:8px 0">
                <span style="width:110px">{{ $row->jenis }}</span>
                <div style="flex:1;background:#eee;height:18px">
                    <div style="width:{{ ($row->omzet / $maks) * 100 }}%;background:var(--gold);height:100%"></div>
                </div>
                <strong style="width:130px;text-align:right">{{ \App\Models\Produk::rupiah((int) $row->omzet) }}</strong>
            </div>
        @endforeach
    @endif
</div>
@endsection
