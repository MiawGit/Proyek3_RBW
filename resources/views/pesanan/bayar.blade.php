@extends('layouts.app')

@section('title', 'Pembayaran '.$pesanan->nomor_pesanan)

@section('content')
<div class="gband"><h1>Pembayaran</h1></div>

<div class="container" style="padding: 20px 24px 60px;">
    <nav class="breadcrumb">
        <a href="{{ route('produk.index') }}">Catalog</a> /
        <a href="{{ route('pesanan.index') }}">Pesanan Saya</a> /
        <b>{{ $pesanan->nomor_pesanan }}</b>
    </nav>

    @if($pesanan->status_pesanan_id !== \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN)
        <div class="panel">
            <h2 style="font-size:22px;margin-bottom:8px">Pesanan {{ $pesanan->nomor_pesanan }}</h2>
            <p style="margin-bottom:14px">Status saat ini: <span class="badge ready">{{ $pesanan->status?->nama }}</span></p>
            <a class="btn btn-solid" href="{{ route('pesanan.index') }}">Lihat Pesanan Saya</a>
        </div>
    @else
        <div class="checkout-layout">
            <div class="panel">
                <h2 style="font-size:20px;margin-bottom:6px">Pilih Metode Pembayaran</h2>
                <p class="note" style="margin-bottom:16px">
                    Simulasi pembayaran online (BR-07). Batas waktu pembayaran hingga
                    <strong>{{ $pesanan->batas_bayar_at?->format('d M Y H:i') }}</strong>.
                </p>

                <form method="POST" action="{{ route('pesanan.konfirmasi', $pesanan) }}">
                    @csrf
                    <div class="pay-methods">
                        @foreach($metodeList as $i => $metode)
                            <label class="pay-option">
                                <input type="radio" name="metode_pembayaran" value="{{ $metode }}" {{ $i === 0 ? 'checked' : '' }}>
                                <span>{{ $metode }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                        <button type="submit" class="btn btn-solid">Bayar Sekarang (Simulasi Lunas)</button>
                    </div>
                </form>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                    <form method="POST" action="{{ route('pesanan.kedaluwarsa', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">Simulasikan Batas Waktu Terlewati</button>
                    </form>
                    <form method="POST" action="{{ route('pesanan.batalkan', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-light btn-sm">Batalkan Pesanan</button>
                    </form>
                </div>
            </div>

            <aside class="panel">
                <h2 style="font-size:20px;margin-bottom:14px">Ringkasan {{ $pesanan->nomor_pesanan }}</h2>
                @foreach($pesanan->items as $item)
                    <div class="sum-row">
                        <span>{{ $item->nama_produk }} ×{{ $item->qty }}</span>
                        <span>{{ \App\Models\Produk::rupiah($item->subtotal) }}</span>
                    </div>
                @endforeach
                <div class="sum-row disc" style="margin-top:8px">
                    <span>Potongan Paket ({{ $pesanan->persen_diskon }}%)</span>
                    <span>− {{ \App\Models\Produk::rupiah($pesanan->nominal_diskon) }}</span>
                </div>
                <div class="sum-row tot">
                    <span>Total Bayar</span>
                    <span>{{ \App\Models\Produk::rupiah($pesanan->total) }}</span>
                </div>

                <div class="note" style="margin-top:14px">
                    <strong>Dikirim ke:</strong><br>
                    {{ $pesanan->nama_penerima }} ({{ $pesanan->no_telepon }})<br>
                    {{ $pesanan->alamat }}, {{ $pesanan->kota }} {{ $pesanan->kode_pos }}
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
