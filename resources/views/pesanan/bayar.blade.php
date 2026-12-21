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
                <h2 style="font-size:20px;margin-bottom:6px">Pembayaran Midtrans</h2>
                <p class="note" style="margin-bottom:16px">
                    Selesaikan pembayaran melalui Midtrans. Batas waktu pembayaran hingga
                    <strong>{{ $pesanan->batas_bayar_at?->format('d M Y H:i') }}</strong>.
                </p>

                @if(! empty($snapError))
                    <p class="note" style="margin-bottom:12px;color:#b4453a">{{ $snapError }}</p>
                @endif

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                    @if($pesanan->snap_token && $clientKeyValid)
                        <button type="button" id="bayar-midtrans" class="btn btn-solid">Bayar Sekarang</button>
                    @endif

                    @if($pesanan->snap_url)
                        <a class="btn {{ $pesanan->snap_token && $clientKeyValid ? '' : 'btn-solid' }}" href="{{ $pesanan->snap_url }}">
                            Buka Halaman Pembayaran
                        </a>
                    @endif

                    <a class="btn btn-light" href="{{ route('pesanan.selesai', $pesanan) }}">Cek Status</a>

                    <form method="POST" action="{{ route('pesanan.snap', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-light">Perbarui Pembayaran</button>
                    </form>
                </div>

                @if($pesanan->snap_token && ! $clientKeyValid)
                    <p class="note" style="margin-top:12px">
                        Popup Snap membutuhkan Sandbox Client Key. Sementara ini gunakan tombol
                        <strong>Buka Halaman Pembayaran</strong>.
                    </p>
                @endif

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

@push('scripts')
    @if($pesanan->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN && $pesanan->snap_token && $clientKeyValid)
        <script src="https://{{ config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com' }}/snap/snap.js"
                data-client-key="{{ config('midtrans.client_key') }}"></script>
        <script>
            const tombolBayar = document.getElementById('bayar-midtrans');
            if (tombolBayar) {
                tombolBayar.addEventListener('click', function () {
                    const selesai = () => { window.location.href = @json(route('pesanan.selesai', $pesanan)); };
                    snap.pay(@json($pesanan->snap_token), {
                        onSuccess: selesai,
                        onPending: selesai,
                        onError: selesai,
                    });
                });
            }
        </script>
    @endif
@endpush
