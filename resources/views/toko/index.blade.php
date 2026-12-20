@extends('layouts.app')

@section('title', 'Toko')

@section('content')
<section class="section">
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">Toko Online</span>
            <h2>Koleksi Siap Dibeli</h2>
            <span class="script">pembayaran aman via Midtrans</span>
            <div class="rule"></div>
        </div>

        <form method="GET" action="{{ route('toko.index') }}" style="max-width:460px;margin:0 auto 30px;display:flex;gap:8px">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..."
                   style="flex:1;padding:11px 14px;border:1px solid var(--line);border-radius:6px;font-family:var(--sans)">
            <button class="btn btn-sm" type="submit">Cari</button>
        </form>

        @if($produk->count())
            <p class="result-info" style="text-align:center;color:var(--muted);margin-bottom:22px">
                Menampilkan <strong>{{ $produk->total() }}</strong> produk
            </p>

            <div class="card-grid">
                @foreach($produk as $p)
                    <div class="product">
                        <a href="{{ route('toko.form', $p) }}">
                            @if($p->gambar)
                                <img src="{{ $p->gambar }}" alt="{{ $p->nama }}" loading="lazy">
                            @else
                                <span class="ph">{{ $p->nama }}</span>
                            @endif
                        </a>
                        <div class="body">
                            <span class="series">{{ $p->seri ?: 'Koleksi' }}</span>
                            <span class="name">{{ $p->nama }}</span>
                            <span class="type">
                                {{ $p->jenis ?: 'Produk' }}
                                @if($p->ukuran) &middot; {{ $p->ukuran }} @endif
                            </span>
                            <span class="price">Rp{{ number_format($p->harga, 0, ',', '.') }}</span>

                            <div style="margin-top:10px">
                                @if($p->cukup(1))
                                    <a class="btn btn-sm" href="{{ route('toko.form', $p) }}">Beli</a>
                                @else
                                    <span class="badge pending">Stok habis</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{ $produk->links() }}
        @else
            <div class="alert" style="background:#faf6ee;color:var(--muted)">
                Produk tidak ditemukan.
            </div>
        @endif
    </div>
</section>
@endsection
