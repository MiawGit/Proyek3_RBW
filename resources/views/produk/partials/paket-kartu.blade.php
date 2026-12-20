@php
    $isi = $paket->items->filter(fn ($i) => $i->produk)->values();
    $adaFoto = $isi->contains(fn ($i) => (bool) $i->produk->gambar_url);
    $stok = $paket->stok_tersedia;
    $habis = $stok !== null && $stok <= 0;
@endphp
<article class="paket-card{{ $habis ? ' is-habis' : '' }}">
    @if($adaFoto)
        <div class="paket-media">
            @foreach($isi as $item)
                @php($pr = $item->produk)
                @if($pr->gambar_url)
                    <a href="{{ route('produk.show', $pr) }}" title="{{ $pr->nama_lengkap }}">
                        <img src="{{ $pr->gambar_url }}" alt="{{ $pr->nama_lengkap }}" loading="lazy">
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    <div class="paket-body">
        <div class="paket-body-head">
            <span class="paket-kicker">Paket {{ $isi->count() }} produk</span>
            @if($paket->persen_hemat > 0)
                <span class="paket-ribbon">Hemat {{ $paket->persen_hemat }}%</span>
            @endif
        </div>
        <h3 class="paket-nama">{{ $paket->nama }}</h3>
        @if($paket->deskripsi)
            <p class="paket-desc">{{ $paket->deskripsi }}</p>
        @endif

        <ul class="paket-isi">
            @foreach($isi as $item)
                @php($pr = $item->produk)
                <li>
                    <a href="{{ route('produk.show', $pr) }}">
                        {{ $pr->nama_lengkap }}@if($item->qty > 1)<span class="x">×{{ $item->qty }}</span>@endif
                    </a>
                    <span class="tag {{ $item->peran === \App\Models\PaketItem::PERAN_STOK_LAMA ? 'gudang' : 'baru' }}">
                        {{ $item->peran === \App\Models\PaketItem::PERAN_STOK_LAMA ? 'Stok Gudang' : 'Koleksi Baru' }}
                    </span>
                </li>
            @endforeach
        </ul>

        <div class="paket-harga">
            <div>
                @if($paket->nominal_diskon > 0)
                    <div class="paket-coret">{{ \App\Models\Produk::rupiah($paket->harga_normal) }}</div>
                @endif
                <div class="paket-now">{{ \App\Models\Produk::rupiah($paket->harga_jual) }}</div>
                @if($paket->nominal_diskon > 0)
                    <div class="paket-hemat">Hemat {{ \App\Models\Produk::rupiah($paket->nominal_diskon) }}</div>
                @endif
            </div>
            @if($stok !== null)
                <div class="paket-sisa">
                    @if($habis)
                        <strong class="habis">Stok habis</strong>
                    @else
                        Tersisa <strong>{{ $stok }}</strong> paket
                    @endif
                </div>
            @endif
        </div>

        @if($habis)
            <button type="button" class="btn paket-cta" disabled>Stok Habis</button>
        @else
            <form method="POST" action="{{ route('keranjang.paket.tambah', $paket) }}" data-add-cart-form>
                @csrf
                <button type="submit" class="btn btn-solid paket-cta">+ Tambah Paket ke Keranjang</button>
            </form>
        @endif
    </div>
</article>
