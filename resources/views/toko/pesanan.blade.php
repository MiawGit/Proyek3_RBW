@extends('toko.layout')
@section('isi')
<div class="card">
    <h2>Pesanan {{ $pesanan->kode }}</h2>
    @foreach ($pesanan->item as $i)
        <p>{{ $i->nama }} × {{ $i->jumlah }}</p>
    @endforeach
    <p>Total: <b>Rp{{ number_format($pesanan->total, 0, ',', '.') }}</b><br>
    Status: <b>{{ ucfirst($pesanan->status) }}</b> {{ $pesanan->metode_bayar }}</p>

    @if ($pesanan->status === 'menunggu')
        <button id="bayar">Bayar sekarang</button>
        <a href="{{ route('toko.selesai', $pesanan) }}">Cek status</a>
    @endif
</div>

@if ($pesanan->status === 'menunggu')
<script src="https://{{ config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com' }}/snap/snap.js"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    const selesai = () => location.href = @json(route('toko.selesai', $pesanan));
    document.getElementById('bayar').onclick = () =>
        snap.pay(@json($pesanan->snap_token), { onSuccess: selesai, onPending: selesai, onError: selesai });
</script>
@endif
@endsection
