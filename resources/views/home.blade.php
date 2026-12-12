@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="hero">
        <span class="script">Koleksi Kami</span>
        <h1>Katalog &amp; Kategori Produk</h1>
        <p>Jelajahi rangkaian busana batik Rumah Batik Wijaya — dari seri koleksi istimewa hingga kategori pakaian untuk setiap momen.</p>
        <div class="rule"></div>
    </div>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Our Premium Collection's</span>
                <h2>Katalog Seri</h2>
                <span class="script">enam seri istimewa</span>
                <div class="rule"></div>
            </div>
            <div class="card-grid cols-3">
                @foreach($seriList as $seri)
                    <a class="tile" href="{{ route('produk.index', ['seri' => $seri->id]) }}">
                        <span class="ph">{{ $seri->nama }}</span>
                        <span class="ov">
                            <span class="t">
                                <span>{{ $seri->produk_count }} produk</span>
                                <strong>{{ $seri->nama }}</strong>
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Jelajahi Berdasarkan Kategori</span>
                <h2>Kategori Produk</h2>
                <span class="script">dua belas kategori</span>
                <div class="rule"></div>
            </div>
            <div class="card-grid">
                @foreach($jenisList as $jenis)
                    <a class="tile" href="{{ route('produk.index', ['jenis' => $jenis->id]) }}" style="aspect-ratio:1/1">
                        <span class="ph">{{ $jenis->nama }}</span>
                        <span class="ov">
                            <span class="t">
                                <span>{{ $jenis->produk_count }} produk</span>
                                <strong>{{ $jenis->nama }}</strong>
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <span class="eyebrow">Produk Terbaru</span>
                <h2>Pilihan Kami</h2>
                <div class="rule"></div>
            </div>
            <div class="card-grid">
                @foreach($terbaru as $produk)
                    <a class="product" href="{{ route('produk.show', $produk) }}">
                        <span class="ph">{{ $produk->nama_model }}</span>
                        <span class="body">
                            <span class="series">{{ $produk->seri->nama }}</span>
                            <span class="name">{{ $produk->nama_lengkap }}</span>
                            <span class="type">{{ $produk->jenis->nama }}</span>
                            <span class="price">Rp{{ number_format($produk->harga, 0, ',', '.') }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
            <div style="text-align:center;margin-top:34px">
                <a class="btn btn-outline" href="{{ route('produk.index') }}">Lihat Semua Produk</a>
            </div>
        </div>
    </section>
@endsection
