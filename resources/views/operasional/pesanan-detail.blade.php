@extends('operasional.layout')

@section('title', 'Detail Pesanan '.$pesanan->nomor_pesanan)

@section('content')
@php
    $batal = in_array($pesanan->status_pesanan_id, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA], true);
@endphp

<div class="admin-head">
    <div>
        <h1>Pesanan {{ $pesanan->nomor_pesanan }}</h1>
        <p class="note">Dibuat {{ $pesanan->created_at?->format('d M Y H:i') }} · Pembeli: {{ $pesanan->user?->name ?? $pesanan->nama_penerima }}</p>
    </div>
    <a class="btn btn-sm btn-light" href="{{ route('admin.pesanan') }}">&larr; Kembali ke daftar pesanan</a>
</div>

<div class="timeline">
    @foreach([1 => 'Menunggu', 2 => 'Lunas', 3 => 'Diproses', 4 => 'Dikirim', 5 => 'Selesai'] as $langkah => $label)
        <div class="{{ ! $batal && $pesanan->status_pesanan_id >= $langkah ? 'done' : '' }}">{{ $label }}</div>
    @endforeach
</div>

@if($batal)
    <div class="alert alert-danger" style="margin-top:14px">
        Pesanan ini berstatus <strong>{{ $pesanan->status?->nama }}</strong> dan tidak diproses lebih lanjut.
    </div>
@endif

<div class="detail-grid" style="margin-top:18px">
    <div class="panel">
        <h2 class="panel-title">Item yang Dibeli</h2>
        <div class="tblwrap" style="border:0">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="r">Harga</th>
                        <th class="r">Qty</th>
                        <th class="r">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pesanan->items as $item)
                        <tr>
                            <td>
                                {{ $item->nama_produk }}
                                @if($item->nama_paket)
                                    <div class="note">Bagian paket: {{ $item->nama_paket }}</div>
                                @endif
                            </td>
                            <td class="r">{{ \App\Models\Produk::rupiah($item->harga_satuan) }}</td>
                            <td class="r">{{ $item->qty }}</td>
                            <td class="r">{{ \App\Models\Produk::rupiah($item->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="max-width:360px;margin-left:auto;margin-top:16px">
            <div class="sum-row"><span>Subtotal</span><span>{{ \App\Models\Produk::rupiah($pesanan->subtotal) }}</span></div>
            <div class="sum-row disc"><span>Diskon paket ({{ (float) $pesanan->persen_diskon }}%)</span><span>-{{ \App\Models\Produk::rupiah($pesanan->nominal_diskon) }}</span></div>
            <div class="sum-row tot"><span>Total</span><span>{{ \App\Models\Produk::rupiah($pesanan->total) }}</span></div>
        </div>
    </div>

    <div class="stack">
        <div class="panel">
            <h2 class="panel-title">Data Pembeli</h2>
            <dl class="detail-list">
                <dt>Nama akun</dt>
                <dd>{{ $pesanan->user?->name ?? '—' }}</dd>
                <dt>Email</dt>
                <dd>{{ $pesanan->user?->email ?? '—' }}</dd>
                <dt>Nama penerima</dt>
                <dd>{{ $pesanan->nama_penerima }}</dd>
                <dt>Telepon</dt>
                <dd>{{ $pesanan->no_telepon }}</dd>
                <dt>Alamat pengiriman</dt>
                <dd>{{ $pesanan->alamat }}, {{ $pesanan->kota }} {{ $pesanan->kode_pos }}</dd>
                @if($pesanan->catatan)
                    <dt>Catatan</dt>
                    <dd>{{ $pesanan->catatan }}</dd>
                @endif
            </dl>
        </div>

        <div class="panel">
            <h2 class="panel-title">Status Pembayaran</h2>
            <dl class="detail-list">
                <dt>Status pesanan</dt>
                <dd>
                    <span class="badge {{ $batal ? 'danger' : ($pesanan->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN ? 'pending' : 'ready') }}">
                        {{ $pesanan->status?->nama }}
                    </span>
                </dd>
                <dt>Metode pembayaran</dt>
                <dd>{{ $pesanan->metode_pembayaran ?: 'Belum dipilih' }}</dd>
                <dt>Dibayar pada</dt>
                <dd>{{ $pesanan->dibayar_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt>Batas pembayaran</dt>
                <dd>{{ $pesanan->batas_bayar_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt>Dikirim pada</dt>
                <dd>{{ $pesanan->dikirim_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt>Nomor resi</dt>
                <dd>{{ $pesanan->nomor_resi ?: '—' }}</dd>
            </dl>

            <div class="form-actions">
                @if($pesanan->status_pesanan_id === \App\Models\StatusPesanan::LUNAS)
                    <form method="POST" action="{{ route('admin.pesanan.proses', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-solid">Proses Pesanan</button>
                    </form>
                @elseif($pesanan->status_pesanan_id === \App\Models\StatusPesanan::DIPROSES)
                    <form method="POST" action="{{ route('admin.pesanan.kirim', $pesanan) }}" class="row" style="width:100%">
                        @csrf
                        <label style="flex:1;min-width:140px">
                            <span>Nomor resi pengiriman</span>
                            <input type="text" name="nomor_resi" required maxlength="80">
                        </label>
                        <button type="submit" class="btn btn-sm btn-solid">Tandai Dikirim</button>
                    </form>
                @else
                    <span class="note">Tidak ada aksi yang diperlukan.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
