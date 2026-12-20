<div id="tas-paket" class="tas" {{ $navKeranjang['total_qty'] === 0 ? 'hidden' : '' }}
     data-init='@json($navKeranjang)'
     data-ubah-produk-tpl="{{ route('keranjang.ubah', ['produk' => '__SLUG__']) }}"
     data-hapus-produk-tpl="{{ route('keranjang.hapus', ['produk' => '__SLUG__']) }}"
     data-ubah-paket-tpl="{{ route('keranjang.paket.ubah', ['paket' => '__SLUG__']) }}"
     data-hapus-paket-tpl="{{ route('keranjang.paket.hapus', ['paket' => '__SLUG__']) }}"
     data-kosongkan-url="{{ route('keranjang.kosongkan') }}">
    <details>
        <summary><span data-jumlah>{{ $navKeranjang['total_qty'] }}</span> item di keranjang</summary>
        <ul data-daftar></ul>
        <button type="button" class="link" data-kosongkan>Kosongkan</button>
    </details>
    <div class="tas-ajakan">
        <span data-ajakan></span>
    </div>
    <div class="tas-total">
        <strong data-total>{{ \App\Models\Produk::rupiah($navKeranjang['total']) }}</strong>
        <span data-hemat>
            @if($navKeranjang['nominal_diskon'] > 0)
                Hemat {{ \App\Models\Produk::rupiah($navKeranjang['nominal_diskon']) }}
            @endif
        </span>
    </div>
    <a class="btn btn-sm btn-solid" href="{{ route('keranjang.index') }}">Checkout &rarr;</a>
</div>
<script src="{{ asset('js/paket.js') }}" defer></script>
