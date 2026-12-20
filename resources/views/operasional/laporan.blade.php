@extends('operasional.layout')

@section('title', 'Laporan Penjualan')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Laporan Penjualan</h1>
<p class="note" style="margin-bottom:16px">Menampilkan pesanan yang telah dibayar (Lunas, Diproses, Dikirim, Selesai).</p>

<form method="GET" class="row" style="margin-bottom:18px">
    <label>
        <span>Dari</span>
        <input type="date" name="dari" value="{{ $filters['dari'] }}" style="padding:6px 8px;border:1px solid #ddd">
    </label>
    <label>
        <span>Sampai</span>
        <input type="date" name="sampai" value="{{ $filters['sampai'] }}" style="padding:6px 8px;border:1px solid #ddd">
    </label>
    <label>
        <span>Tipe</span>
        <select name="tipe" style="padding:7px 8px;border:1px solid #ddd">
            <option value="">Semua</option>
            <option value="satuan" @selected($filters['tipe'] === 'satuan')>Satuan</option>
            <option value="paket" @selected($filters['tipe'] === 'paket')>Paket Sale</option>
        </select>
    </label>
    <label>
        <span>Kategori</span>
        <select name="jenis_id" style="padding:7px 8px;border:1px solid #ddd">
            <option value="0">Semua</option>
            @foreach($jenisList as $j)
                <option value="{{ $j->id }}" @selected($filters['jenisId'] === $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn btn-sm btn-solid">Terapkan</button>
    <a class="btn btn-sm" href="{{ route($area.'.laporan', array_filter($filters) + ['export' => 'csv']) }}">Ekspor CSV</a>
</form>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor</th>
                <th>Customer</th>
                <th>Produk</th>
                <th class="r">Potongan</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $o)
                <tr>
                    <td>{{ $o->created_at?->format('d M Y') }}</td>
                    <td><strong>{{ $o->nomor_pesanan }}</strong></td>
                    <td>{{ $o->user?->name ?? $o->nama_penerima }}</td>
                    <td class="note">
                        @foreach($o->items as $item)
                            <div>{{ $item->nama_produk }} ×{{ $item->qty }}</div>
                        @endforeach
                    </td>
                    <td class="r">{{ \App\Models\Produk::rupiah($o->nominal_diskon) }}</td>
                    <td class="r">{{ \App\Models\Produk::rupiah($o->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="note">Tidak ada data penjualan untuk filter ini.</td></tr>
            @endforelse
            <tr>
                <th colspan="4">Total {{ $rows->count() }} pesanan terbayar</th>
                <th class="r">{{ \App\Models\Produk::rupiah((int) $rows->sum('nominal_diskon')) }}</th>
                <th class="r">{{ \App\Models\Produk::rupiah((int) $rows->sum('total')) }}</th>
            </tr>
        </tbody>
    </table>
</div>
@endsection
