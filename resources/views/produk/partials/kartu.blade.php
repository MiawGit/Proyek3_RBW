<article class="product">
    <a class="product-link" href="{{ route('produk.show', $p) }}">
        <span class="ph">
            @if($p->gambar_url)
                <img src="{{ $p->gambar_url }}" alt="{{ $p->nama_lengkap }}" loading="lazy">
            @else
                {!! \App\Support\MotifArt::svg($p->motif?->nama) !!}
            @endif
        </span>
        <span class="body">
            <span class="name">{{ $p->nama_lengkap }}</span>
            <span class="series">{{ $p->seri->nama }}</span>
            <span class="price">
                {{ \App\Models\Produk::rupiah($p->harga) }}@if($p->harga_maks) <small>mulai</small>@endif
                @if($p->stok !== null)
                    @if($p->stok <= 0)
                        <small class="stok-habis">stok habis</small>
                    @elseif($p->stok <= 2)
                        <small>sisa {{ $p->stok }}</small>
                    @else
                        <small>stok {{ $p->stok }}</small>
                    @endif
                @endif
            </span>
        </span>
    </a>
    @if($p->stok !== null && $p->stok <= 0)
        <button type="button" class="add-paket" disabled>Stok habis</button>
    @else
        <form method="POST" action="{{ route('keranjang.tambah', $p) }}" data-add-cart-form data-slug="{{ $p->slug }}">
            @csrf
            <button type="submit" class="add-paket">+ Keranjang</button>
        </form>
    @endif
</article>
