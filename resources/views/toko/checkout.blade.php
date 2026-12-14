@extends('toko.layout')
@section('isi')
<div class="card">
    <h2>{{ $produk->nama }}</h2>
    <p>Rp{{ number_format($produk->harga, 0, ',', '.') }}</p>
    @foreach ($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach
    <form method="post" action="{{ route('toko.bayar', $produk) }}">
        @csrf
        <label>Nama</label><input name="nama_pembeli" value="{{ old('nama_pembeli') }}" required>
        <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
        <label>No. HP</label><input name="telepon" value="{{ old('telepon') }}" required>
        <label>Jumlah</label><input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" max="10" required>
        <button>Lanjut ke pembayaran</button>
    </form>
</div>
@endsection
