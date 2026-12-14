@extends('toko.layout')
@section('isi')
<form><input name="q" value="{{ request('q') }}" placeholder="Cari produk lalu tekan Enter"></form>
<div class="grid">
@forelse ($produk as $p)
    <div class="card">
        @if ($p->gambar)<img src="{{ $p->gambar }}" alt="{{ $p->nama }}">@endif
        <p><b>{{ $p->nama }}</b><br>{{ $p->jenis }} · {{ $p->ukuran }}<br>Rp{{ number_format($p->harga, 0, ',', '.') }}</p>
        @if ($p->cukup(1))<a href="{{ route('toko.form', $p) }}">Beli</a>@else Habis @endif
    </div>
@empty
    <p>Produk tidak ditemukan.</p>
@endforelse
</div>
<p>
@if ($produk->previousPageUrl())<a href="{{ $produk->previousPageUrl() }}">&larr; Sebelumnya</a>@endif
Halaman {{ $produk->currentPage() }} / {{ $produk->lastPage() }}
@if ($produk->nextPageUrl())<a href="{{ $produk->nextPageUrl() }}">Berikutnya &rarr;</a>@endif
</p>
@endsection
