@extends('layouts.app')

@section('title', 'Keranjang & Checkout')

@section('content')
<div class="gband"><h1>Keranjang &amp; Checkout</h1></div>

<div class="container" style="padding: 20px 24px 60px;">
    <nav class="breadcrumb">
        <a href="{{ route('produk.index') }}">Catalog</a> / <b>Keranjang</b>
    </nav>

    @if($ringkasan['total_qty'] === 0)
        <div class="panel">
            <p style="margin-bottom:14px">Keranjang belanja masih kosong.</p>
            <a class="btn btn-solid" href="{{ route('paket.index') }}">Lihat Semua Paket</a>
            <a class="btn" href="{{ route('produk.index') }}">Belanja Katalog</a>
        </div>
    @else
        <div class="checkout-layout">
            <div>
                <div class="tblwrap">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="r">Harga</th>
                                <th>Jumlah</th>
                                <th class="r">Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ringkasan['items'] as $item)
                                @php($p = $item['produk'])
                                <tr>
                                    <td>
                                        <div style="display:flex;gap:12px;align-items:center">
                                            @if($p->gambar_url)
                                                <img src="{{ $p->gambar_url }}" alt="{{ $p->nama_lengkap }}" style="width:48px;height:56px;object-fit:cover;object-position:top;flex:none;border:1px solid #eee">
                                            @endif
                                            <div>
                                                <a href="{{ route('produk.show', $p) }}" style="font-weight:600">{{ $p->nama_lengkap }}</a>
                                                <div class="note">
                                                    {{ $p->seri?->nama }}
                                                    @if($p->sale)
                                                        · <strong style="color:var(--gold-dark)">Paket Sale</strong>
                                                    @else
                                                        · Reguler
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="r">{{ \App\Models\Produk::rupiah($item['harga_satuan']) }}</td>
                                    <td>
                                        <div class="qty-inline">
                                            <form method="POST" action="{{ route('keranjang.ubah', $p) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item['qty'] - 1 }}">
                                                <button type="submit" class="btn btn-sm btn-light">−</button>
                                            </form>
                                            <span>{{ $item['qty'] }}</span>
                                            <form method="POST" action="{{ route('keranjang.ubah', $p) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item['qty'] + 1 }}">
                                                <button type="submit" class="btn btn-sm btn-light">+</button>
                                            </form>
                                        </div>
                                        @if($p->stok !== null)
                                            <div class="note">stok {{ $p->stok }}</div>
                                        @endif
                                    </td>
                                    <td class="r">{{ \App\Models\Produk::rupiah($item['subtotal']) }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('keranjang.hapus', $p) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach

                            @foreach($ringkasan['pakets'] as $pk)
                                @php($pak = $pk['paket'])
                                <tr>
                                    <td>
                                        <div style="display:flex;gap:12px;align-items:center">
                                            @if($pak->items->first()?->produk?->gambar_url)
                                                <img src="{{ $pak->items->first()->produk->gambar_url }}" alt="{{ $pak->nama }}" style="width:48px;height:56px;object-fit:cover;object-position:top;flex:none;border:1px solid #eee">
                                            @endif
                                            <div>
                                                <span style="font-weight:600">{{ $pak->nama }}</span>
                                                <div class="note">
                                                    Paket · {{ $pak->items->count() }} produk
                                                    @if($pk['nominal_diskon'] > 0)
                                                        · <strong style="color:var(--gold-dark)">Hemat {{ \App\Models\Produk::rupiah($pk['nominal_diskon']) }}</strong>
                                                    @endif
                                                </div>
                                                <div class="note">
                                                    @foreach($pak->items as $pi)
                                                        @if($pi->produk){{ $pi->produk->nama_lengkap }} ×{{ $pi->qty }}@if(! $loop->last), @endif @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="r">{{ \App\Models\Produk::rupiah($pk['harga_jual']) }}</td>
                                    <td>
                                        <div class="qty-inline">
                                            <form method="POST" action="{{ route('keranjang.paket.ubah', $pak) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $pk['qty'] - 1 }}">
                                                <button type="submit" class="btn btn-sm btn-light">−</button>
                                            </form>
                                            <span>{{ $pk['qty'] }}</span>
                                            <form method="POST" action="{{ route('keranjang.paket.ubah', $pak) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $pk['qty'] + 1 }}">
                                                <button type="submit" class="btn btn-sm btn-light">+</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="r">{{ \App\Models\Produk::rupiah($pk['subtotal']) }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('keranjang.paket.hapus', $pak) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
                    <a class="btn btn-sm" href="{{ route('produk.index') }}">+ Tambah Produk Lain</a>
                    <a class="btn btn-sm" href="{{ route('paket.index') }}">Lihat Semua Paket</a>
                    <form method="POST" action="{{ route('keranjang.kosongkan') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-light">Kosongkan Keranjang</button>
                    </form>
                </div>

                <div class="panel" style="margin-top:22px">
                    <h2 style="font-size:20px;margin-bottom:14px">Data Pengiriman</h2>
                    @auth
                        <form id="form-checkout" method="POST" action="{{ route('checkout') }}" class="form-grid">
                            @csrf
                            <div class="field">
                                <label for="nama_penerima">Nama Penerima</label>
                                <input id="nama_penerima" name="nama_penerima" type="text" required value="{{ old('nama_penerima', auth()->user()->name) }}">
                            </div>
                            <div class="field">
                                <label for="no_telepon">No. Telepon / WhatsApp</label>
                                <input id="no_telepon" name="no_telepon" type="text" required value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="field full">
                                <label for="alamat">Alamat Lengkap</label>
                                <textarea id="alamat" name="alamat" rows="2" required>{{ old('alamat') }}</textarea>
                            </div>
                            <div class="field">
                                <label for="kota">Kota / Kabupaten</label>
                                <input id="kota" name="kota" type="text" required value="{{ old('kota') }}">
                            </div>
                            <div class="field">
                                <label for="kode_pos">Kode Pos</label>
                                <input id="kode_pos" name="kode_pos" type="text" required value="{{ old('kode_pos') }}">
                            </div>
                            <div class="field full">
                                <label for="catatan">Catatan (opsional)</label>
                                <input id="catatan" name="catatan" type="text" value="{{ old('catatan') }}" placeholder="Catatan pengiriman atau ukuran">
                            </div>
                        </form>
                    @else
                        <p class="note" style="margin-bottom:14px">
                            Silakan masuk terlebih dahulu untuk melanjutkan checkout. Keranjang kamu tetap tersimpan.
                        </p>
                        <a class="btn btn-solid" href="{{ route('login') }}">Masuk untuk Checkout</a>
                        <a class="btn" href="{{ route('register') }}">Daftar Akun Baru</a>
                    @endauth
                </div>
            </div>

            <aside class="panel" style="position:sticky;top:90px">
                <h2 style="font-size:20px;margin-bottom:14px">Ringkasan Pesanan</h2>
                <div class="sum-row">
                    <span>Subtotal ({{ $ringkasan['total_qty'] }} item)</span>
                    <span>{{ \App\Models\Produk::rupiah($ringkasan['subtotal']) }}</span>
                </div>
                @if($ringkasan['nominal_diskon'] > 0)
                    <div class="sum-row disc">
                        <span>Potongan Paket ({{ $ringkasan['jumlah_item_paket'] }} paket · {{ $ringkasan['persen_diskon'] }}%)</span>
                        <span>− {{ \App\Models\Produk::rupiah($ringkasan['nominal_diskon']) }}</span>
                    </div>
                @endif
                <div class="sum-row tot">
                    <span>Total Bayar</span>
                    <span>{{ \App\Models\Produk::rupiah($ringkasan['total']) }}</span>
                </div>

                <p class="note" style="margin-top:10px">
                    Potongan hanya berlaku untuk paket hemat (BR-05, BR-06). Harga dan potongan dikunci saat pesanan dibuat (BR-03).
                </p>

                @auth
                    <button type="submit" form="form-checkout" class="btn btn-solid" style="width:100%;margin-top:16px">
                        Checkout &amp; Buat Pesanan
                    </button>
                @else
                    <a class="btn btn-solid" href="{{ route('login') }}" style="width:100%;margin-top:16px">
                        Masuk untuk Checkout
                    </a>
                @endauth
            </aside>
        </div>
    @endif
</div>
@endsection
