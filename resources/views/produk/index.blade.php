@extends('layouts.app')

@section('title', 'Katalog Produk')

@section('content')
<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Katalog</span>
            <h2>Produk Rumah Batik Wijaya</h2>
            <div class="rule"></div>
        </div>

        <div class="catalog-layout">
            <aside class="filters">
                <form method="GET" action="{{ route('produk.index') }}">
                    <h3>Filter</h3>

                    <div class="filter-group">
                        <label for="f-seri">Seri</label>
                        <select id="f-seri" name="seri">
                            <option value="">Semua Seri</option>
                            @foreach($seriList as $seri)
                                <option value="{{ $seri->id }}" @selected($seri->id == ($filters['seri'] ?? null))>{{ $seri->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="f-jenis">Kategori</label>
                        <select id="f-jenis" name="jenis">
                            <option value="">Semua Kategori</option>
                            @foreach($jenisList as $jenis)
                                <option value="{{ $jenis->id }}" @selected($jenis->id == ($filters['jenis'] ?? null))>{{ $jenis->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="f-motif">Motif</label>
                        <select id="f-motif" name="motif">
                            <option value="">Semua Motif</option>
                            @foreach($motifList as $motif)
                                <option value="{{ $motif->id }}" @selected($motif->id == ($filters['motif'] ?? null))>{{ $motif->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="f-q">Cari</label>
                        <input id="f-q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama produk / model...">
                    </div>

                    <div class="filter-actions">
                        <button class="btn btn-sm" type="submit" style="flex:1">Terapkan</button>
                        <a class="btn btn-light btn-sm" href="{{ route('produk.index') }}">Reset</a>
                    </div>
                </form>
            </aside>

            <div>
                <p class="result-info">Menampilkan <strong>{{ $produk->total() }}</strong> produk</p>

                @if($produk->count())
                    <div class="card-grid">
                        @foreach($produk as $p)
                            <a class="product" href="{{ route('produk.show', $p) }}">
                                <span class="ph">{{ $p->nama_model }}</span>
                                <span class="body">
                                    <span class="series">{{ $p->seri->nama }}</span>
                                    <span class="name">{{ $p->nama_lengkap }}</span>
                                    <span class="type">{{ $p->jenis->nama }}</span>
                                    <span class="price">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    {{ $produk->links() }}
                @else
                    <div class="alert" style="background:#faf6ee;color:var(--muted)">
                        Tidak ada produk yang cocok dengan filter tersebut.
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
