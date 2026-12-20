@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
<div class="gband"><h1>Pesanan Saya</h1></div>

<div class="container" style="padding: 20px 24px 60px;">
    <nav class="breadcrumb">
        <a href="{{ route('produk.index') }}">Catalog</a> / <b>Pesanan Saya</b>
    </nav>

    @if($pesananList->isEmpty())
        <div class="panel">
            <p style="margin-bottom:14px">Kamu belum memiliki pesanan.</p>
            <a class="btn btn-solid" href="{{ route('produk.index') }}">Belanja Katalog</a>
            <a class="btn" href="{{ route('paket.index') }}">Lihat Paket Hemat</a>
        </div>
    @else
        @php
            $tahapan = [
                \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN => 'Menunggu Pembayaran',
                \App\Models\StatusPesanan::LUNAS => 'Lunas',
                \App\Models\StatusPesanan::DIPROSES => 'Diproses',
                \App\Models\StatusPesanan::DIKIRIM => 'Dikirim',
                \App\Models\StatusPesanan::SELESAI => 'Selesai',
            ];
            $urutan = array_keys($tahapan);
        @endphp

        @foreach($pesananList as $o)
            <div class="panel" style="margin-bottom:18px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                    <div>
                        <strong style="font-size:17px">{{ $o->nomor_pesanan }}</strong>
                        <span class="note" style="margin-left:8px">{{ $o->created_at?->format('d M Y H:i') }}</span>
                    </div>
                    <span class="badge {{ in_array($o->status_pesanan_id, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA]) ? 'danger' : 'ready' }}">
                        {{ $o->status?->nama }}
                    </span>
                </div>

                @if(in_array($o->status_pesanan_id, $urutan, true))
                    @php($pos = array_search($o->status_pesanan_id, $urutan, true))
                    <div class="timeline">
                        @foreach($tahapan as $sid => $label)
                            @php($idx = array_search($sid, $urutan, true))
                            <div class="{{ $idx <= $pos ? 'done' : '' }}">{{ $label }}</div>
                        @endforeach
                    </div>
                @else
                    <p class="note" style="margin:10px 0">Pesanan {{ strtolower($o->status?->nama ?? '') }} — stok produk telah dikembalikan.</p>
                @endif

                <div class="note" style="margin:10px 0">
                    @foreach($o->items as $item)
                        <span>{{ $item->nama_produk }} ×{{ $item->qty }}@if($item->is_paket_sale) (Paket)@endif</span>@if(!$loop->last) · @endif
                    @endforeach
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px">
                    <div>
                        <strong style="font-size:16px">{{ \App\Models\Produk::rupiah($o->total) }}</strong>
                        @if($o->nominal_diskon > 0)
                            <span class="note">(hemat {{ \App\Models\Produk::rupiah($o->nominal_diskon) }} · {{ $o->persen_diskon }}%)</span>
                        @endif
                        @if($o->nomor_resi)
                            <span class="note">· Resi: <strong>{{ $o->nomor_resi }}</strong></span>
                        @endif
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        @if($o->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN)
                            <a class="btn btn-sm btn-solid" href="{{ route('pesanan.bayar', $o) }}">Bayar</a>
                            <form method="POST" action="{{ route('pesanan.batalkan', $o) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">Batalkan</button>
                            </form>
                        @elseif($o->status_pesanan_id === \App\Models\StatusPesanan::DIKIRIM)
                            <form method="POST" action="{{ route('pesanan.terima', $o) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-solid">Konfirmasi Diterima</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
