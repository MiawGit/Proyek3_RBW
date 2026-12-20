@extends('layouts.app')

@section('title', 'Checkout - '.$produk->nama)

@section('content')
<section class="section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a> /
            <a href="{{ route('toko.index') }}">Toko</a> /
            <span>{{ $produk->nama }}</span>
        </nav>

        @php
            $maks = $produk->stok === null ? 10 : max(1, min(10, (int) $produk->stok));
        @endphp

        <div class="checkout-grid">
            <div class="auth-card" style="max-width:none">
                @if($produk->gambar)
                    <img src="{{ $produk->gambar }}" alt="{{ $produk->nama }}"
                         style="width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:6px;margin-bottom:18px">
                @else
                    <div class="ph" style="aspect-ratio:1/1;border-radius:6px;display:grid;place-items:center;background:linear-gradient(160deg,#f4ead4,#e7d7b6);color:var(--gold-dark);font-family:var(--serif);font-size:24px;padding:24px;text-align:center">
                        {{ $produk->nama }}
                    </div>
                @endif

                <span class="badge pending">{{ $produk->seri ?: 'Koleksi' }}</span>
                <h1 style="font-family:var(--serif);font-size:26px;font-weight:500;margin:10px 0 6px">{{ $produk->nama }}</h1>
                <p style="color:var(--muted)">{{ $produk->jenis ?: 'Produk' }} @if($produk->ukuran) &middot; Ukuran {{ $produk->ukuran }} @endif</p>
                <p style="font-size:24px;font-weight:600;color:var(--gold-dark);margin-top:12px">
                    Rp{{ number_format($produk->harga, 0, ',', '.') }}
                </p>
                <p style="font-size:13px;color:var(--muted);margin-top:10px">
                    Stok: {{ $produk->stok === null ? 'tersedia' : $produk->stok.' pcs' }}
                </p>
            </div>

            <div class="auth-card" style="max-width:none">
                <h1 style="text-align:left">Data Pembeli</h1>
                <p class="sub" style="text-align:left">Pembayaran diproses aman oleh Midtrans.</p>

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('toko.bayar', $produk) }}">
                    @csrf

                    <div class="field">
                        <label for="nama_pembeli">Nama lengkap</label>
                        <input id="nama_pembeli" name="nama_pembeli" value="{{ old('nama_pembeli', auth()->user()->name ?? '') }}" required>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required>
                    </div>

                    <div class="field">
                        <label for="telepon">No. HP</label>
                        <input id="telepon" name="telepon" value="{{ old('telepon') }}" required>
                    </div>

                    <div class="field">
                        <label for="jumlah">Jumlah</label>
                        <input id="jumlah" type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" max="{{ $maks }}" required>
                    </div>

                    <p style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--line);padding-top:16px;margin-top:4px">
                        <span>Total pembayaran</span>
                        <strong id="total" style="font-size:20px;color:var(--gold-dark)">Rp{{ number_format($produk->harga, 0, ',', '.') }}</strong>
                    </p>

                    <button class="btn" type="submit" style="width:100%;margin-top:12px">Lanjut ke Pembayaran</button>
                    <p style="text-align:center;font-size:12px;color:var(--muted);margin-top:12px">
                        Anda akan diarahkan ke halaman pembayaran Midtrans.
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const harga = {{ (int) $produk->harga }};
    const inputJumlah = document.getElementById('jumlah');
    const total = document.getElementById('total');
    const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');

    function hitungTotal() {
        const jumlah = Math.max(1, parseInt(inputJumlah.value, 10) || 1);
        total.textContent = rupiah(harga * jumlah);
    }

    inputJumlah.addEventListener('input', hitungTotal);
    hitungTotal();
</script>
@endpush
