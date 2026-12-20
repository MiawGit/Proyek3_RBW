@extends('layouts.app')

@section('title', $produk->nama_lengkap)

@section('content')
<section class="section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('produk.index') }}">Catalog</a> /
            <span>{{ $produk->nama_model }}</span>
        </nav>

        <div class="detail">
            <div class="ph">
                @if($produk->gambar_url)
                    <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_lengkap }}">
                @else
                    {!! \App\Support\MotifArt::svg($produk->motif?->nama) !!}
                @endif
            </div>

            <div>
                <div class="series">{{ $produk->seri->nama }}</div>
                <h1>{{ $produk->nama_lengkap }}</h1>
                <p style="color:var(--muted);margin-top:6px">Kategori: {{ $produk->jenis->nama }}</p>

                <div class="price">
                    {{ \App\Models\Produk::rupiah($produk->harga) }}
                    @if($produk->harga_maks)
                        — {{ \App\Models\Produk::rupiah($produk->harga_maks) }}
                        <span class="max">harga bervariasi</span>
                    @endif
                </div>

                @if($produk->stok !== null && $produk->stok <= 0)
                    <button type="button" class="btn" disabled>Stok Habis</button>
                @else
                    <form method="POST" action="{{ route('keranjang.tambah', $produk) }}" class="detail-cart-form" data-add-cart-form>
                        @csrf
                        <label class="qty-box">
                            <span>Jumlah</span>
                            <input type="number" name="qty" value="1" min="1" @if($produk->stok !== null) max="{{ $produk->stok }}" @endif>
                        </label>
                        <button type="submit" class="btn btn-solid">+ Tambah ke Keranjang</button>
                        <a class="btn" href="{{ route('keranjang.index') }}">Checkout</a>
                    </form>
                @endif

                <div style="display:flex;flex-wrap:wrap;gap:8px;margin:14px 0">
                    @if($produk->ukuran)
                        <span class="badge pending">Ukuran {{ $produk->ukuran }}</span>
                    @endif
                    {{-- Status internal gudang tidak ditampilkan ke pembeli. --}}
                    @if($produk->statusKesiapan?->nama === 'Siap Dijual')
                        <span class="badge ready">Siap Dijual</span>
                    @endif
                    @if($produk->stok)
                        <span class="badge ready">Stok {{ $produk->stok }}</span>
                    @endif
                </div>

                <div class="spec">
                    <h3>Detail Produk</h3>
                    <table>
                        @php
                            $measurements = [
                                'lingkar_badan_cm' => 'Lingkar Badan',
                                'panjang_baju_cm' => 'Panjang Baju',
                                'lingkar_lengan_cm' => 'Lingkar Lengan',
                                'lingkar_ketiak_cm' => 'Lingkar Ketiak',
                                'panjang_lengan_cm' => 'Panjang Lengan',
                                'panjang_samping_cm' => 'Panjang Samping',
                                'lingkar_pinggang_cm' => 'Lingkar Pinggang',
                                'panjang_rok_cm' => 'Panjang Rok',
                                'panjang_scarf_cm' => 'Panjang Scarf',
                            ];
                        @endphp
                        <tr>
                            <td>Motif</td>
                            <td>{{ $produk->motif?->nama ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td>Bahan Utama</td>
                            <td>{{ $produk->bahanUtama?->nama ?? '—' }}</td>
                        </tr>
                        @if($produk->bahanKombinasi)
                            <tr>
                                <td>Bahan Kombinasi</td>
                                <td>{{ $produk->bahanKombinasi->nama }}</td>
                            </tr>
                        @endif
                        @if($produk->berat_g)
                            <tr>
                                <td>Berat</td>
                                <td>{{ $produk->berat_g }} g</td>
                            </tr>
                        @endif
                        @foreach($measurements as $field => $label)
                            @if($produk->{$field})
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>{{ rtrim(rtrim(number_format((float) $produk->{$field}, 1, ',', ''), '0'), ',') }} cm</td>
                                </tr>
                            @endif
                        @endforeach
                    </table>
                </div>

            </div>
        </div>

        <div class="pelengkap">
            @if($pelengkap->count())
                <h2 class="sec">{{ $produk->sale ? 'Lengkapi paketmu' : 'Seri '.$produk->seri->nama }}</h2>
                <div class="card-grid">
                    @foreach($pelengkap as $p)
                        @include('produk.partials.kartu', ['p' => $p])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@include('produk.partials.tas')
@endsection
