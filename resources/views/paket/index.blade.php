@extends('layouts.app')

@section('title', 'Paket Hemat')

@section('content')
<div class="gband"><h1>Paket Hemat</h1></div>

<div class="container">
    <nav class="breadcrumb"><a href="{{ route('produk.index') }}">Catalog</a> / <b>Paket Hemat</b></nav>

    <section class="paket-spotlight paket-page" aria-labelledby="paket-page-judul">
        <div class="paket-spotlight-head">
            <span class="paket-eyebrow">Paket Hemat Eksklusif</span>
            <h2 id="paket-page-judul">Semua Paket dalam Satu Halaman</h2>
            <p>Temukan kombinasi koleksi terbaru dan pilihan stok gudang yang paling sesuai untukmu.</p>
        </div>

        <form method="GET" action="{{ route('paket.index') }}" class="paket-filter">
            <input type="search" name="q" placeholder="Cari nama paket atau produk..." aria-label="Cari paket" value="{{ $filters['q'] }}">
            <select name="seri" aria-label="Filter koleksi">
                <option value="">Semua koleksi</option>
                @foreach($seriList as $seri)
                    <option value="{{ $seri->id }}" @selected($filters['seri'] === $seri->id)>{{ $seri->nama }}</option>
                @endforeach
            </select>
            <select name="urut" aria-label="Urutkan paket">
                @foreach($urutanList as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filters['urut'] === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-solid">Terapkan</button>
            @if($adaFilter)
                <a class="btn btn-sm paket-reset" href="{{ route('paket.index') }}">Reset</a>
            @endif
        </form>

        <div class="paket-result">
            <span>Menampilkan <strong>{{ $paketList->count() }}</strong> dari <strong>{{ $paketTotal }}</strong> paket</span>
            @if($paketList->lastPage() > 1)
                <span>Halaman {{ $paketList->currentPage() }} / {{ $paketList->lastPage() }}</span>
            @endif
        </div>

        @if($paketList->count())
            <div class="paket-grid">
                @foreach($paketList as $paket)
                    @include('produk.partials.paket-kartu', ['paket' => $paket])
                @endforeach
            </div>
            {{ $paketList->links() }}
        @else
            <div class="paket-empty">
                <p>Belum ada paket yang cocok dengan pencarianmu.</p>
                @if($adaFilter)
                    <a class="btn btn-sm btn-solid" href="{{ route('paket.index') }}">Lihat Semua Paket</a>
                @else
                    <a class="btn btn-sm btn-solid" href="{{ route('produk.index') }}">Jelajahi Katalog</a>
                @endif
            </div>
        @endif
    </section>
</div>

@include('produk.partials.tas')
@endsection
