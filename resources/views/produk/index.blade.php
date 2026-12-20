@extends('layouts.app')

@php
    $aktif = array_filter($filters, fn ($v) => $v !== null && $v !== '' && $v !== 'default');
    $judulJenis = $jenisList->firstWhere('id', $filters['jenis'])?->nama;
    $judul = $judulJenis ?? 'Catalog';
@endphp

@section('title', $judul)

@section('content')
<div class="gband"><h1>{{ $judul }}</h1></div>

<div class="container">
    @if($paketList->isNotEmpty())
        <section id="paket-bundling" class="paket-spotlight" aria-labelledby="paket-judul">
            <div class="paket-spotlight-head">
                <span class="paket-eyebrow">Paket Hemat Eksklusif</span>
                <h2 id="paket-judul">Koleksi Terbaik dalam Satu Harga</h2>
                <p>Paduan koleksi terbaru dan pilihan stok gudang — harga lebih istimewa, stok terbatas.</p>
                <a class="paket-more" href="{{ route('paket.index') }}">Lihat Semua Paket ({{ $paketTotal }}) &rarr;</a>
            </div>

            <div class="paket-grid">
                @foreach($paketList as $paket)
                    @include('produk.partials.paket-kartu', ['paket' => $paket])
                @endforeach
            </div>
        </section>
    @endif

    <nav class="breadcrumb"><a href="{{ route('produk.index') }}">Catalog</a>@if($judulJenis) / <b>{{ $judulJenis }}</b>@endif</nav>

    <div class="catalog-layout">
        <aside class="filters">
            <form method="GET" action="{{ route('produk.index') }}">
                <h4>Filter harga</h4>
                <div class="duo">
                    <input type="number" name="min" min="0" placeholder="Min" aria-label="Harga minimum" value="{{ $filters['min'] }}">
                    <input type="number" name="max" min="0" placeholder="Max" aria-label="Harga maksimum" value="{{ $filters['max'] }}">
                </div>
                <input type="search" name="q" placeholder="Cari nama produk" aria-label="Cari" value="{{ $filters['q'] }}">
                @foreach(['seri', 'jenis', 'motif', 'urut'] as $k)
                    @if(isset($aktif[$k]))<input type="hidden" name="{{ $k }}" value="{{ $aktif[$k] }}">@endif
                @endforeach
                <button class="btn btn-sm" type="submit">Filter</button>
                @if($aktif)<a class="btn btn-sm btn-light" href="{{ route('produk.index') }}">Reset</a>@endif
            </form>

            @foreach([['seri', "Our Collection's", $seriList], ['jenis', 'Categories', $jenisList]] as [$kunci, $label, $daftar])
                <h4>{{ $label }}</h4>
                <ul>
                    @foreach($daftar as $item)
                        <li class="{{ $filters[$kunci] === $item->id ? 'on' : '' }}">
                            <a href="{{ route('produk.index', array_merge($aktif, [$kunci => $item->id])) }}">
                                <span>{{ $item->nama }}</span><span>({{ $item->produk_count }})</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </aside>

        <div>
            <form class="toolbar" method="GET" action="{{ route('produk.index') }}">
                <span>{{ $produk->total() }} produk</span>
                @foreach($aktif as $k => $v)
                    @if($k !== 'urut')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                @endforeach
                <select name="urut" aria-label="Urutkan" onchange="this.form.submit()">
                    @foreach($urutanList as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($nilai === $filters['urut'])>{{ $label }}</option>
                    @endforeach
                </select>
            </form>

            @if($produk->count())
                <div class="card-grid cols-3">
                    @foreach($produk as $p)
                        @include('produk.partials.kartu', ['p' => $p])
                    @endforeach
                </div>
                {{ $produk->links() }}
            @else
                <p class="note">Tidak ada produk yang cocok dengan filter ini.</p>
            @endif
        </div>
    </div>
</div>

@include('produk.partials.tas')
@endsection
