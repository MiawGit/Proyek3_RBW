@extends('layouts.app')

@section('title', $produk->nama_lengkap)

@section('content')
<section class="section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> /
            <a href="{{ route('produk.index') }}">Katalog</a> /
            <span>{{ $produk->nama_model }}</span>
        </nav>

        <div class="detail">
            <div class="ph">{{ $produk->nama_model }}</div>

            <div>
                <div class="series">{{ $produk->seri->nama }}</div>
                <h1>{{ $produk->nama_lengkap }}</h1>
                <p style="color:var(--muted);margin-top:6px">Kategori: {{ $produk->jenis->nama }}</p>

                <div class="price">
                    @if($produk->harga_maks)
                        Rp{{ number_format($produk->harga, 0, ',', '.') }} — Rp{{ number_format($produk->harga_maks, 0, ',', '.') }}
                        <span class="max">harga bervariasi</span>
                    @else
                        Rp{{ number_format($produk->harga, 0, ',', '.') }}
                    @endif
                </div>

                <div style="display:flex;flex-wrap:wrap;gap:8px;margin:14px 0">
                    @if($produk->ukuran)
                        <span class="badge pending">Ukuran {{ $produk->ukuran }}</span>
                    @endif
                    <span class="badge {{ $produk->statusKesiapan && $produk->statusKesiapan->nama === 'Siap Dijual' ? 'ready' : 'pending' }}">
                        {{ $produk->statusKesiapan?->nama ?? 'Belum dicek' }}
                    </span>
                    @if($produk->stok)
                        <span class="badge ready">Stok {{ $produk->stok }}</span>
                    @endif
                </div>

                <div style="margin: 6px 0 20px">
                    @if($tokoProduk)
                        <a class="btn" href="{{ route('toko.form', $tokoProduk) }}">Beli Sekarang</a>
                    @else
                        <a class="btn btn-outline" href="{{ route('toko.index') }}">Lihat Toko</a>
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

                @if($produk->url_sumber)
                    <p style="margin-top:18px;font-size:13px;color:var(--muted)">
                        Sumber data: <a href="{{ $produk->url_sumber }}" target="_blank" rel="noopener" style="color:var(--gold-dark)">{{ $produk->url_sumber }}</a>
                    </p>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
