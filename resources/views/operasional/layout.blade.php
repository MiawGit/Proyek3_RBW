<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Rumah Batik Wijaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="dash">
    <aside>
        <div class="who">Rumah Batik Wijaya</div>
        <div class="who2">DASHBOARD {{ $area === 'admin' ? 'ADMIN' : 'STAFF' }}</div>

        @if($area === 'admin')
            <a class="{{ request()->routeIs('admin.index') ? 'on' : '' }}" href="{{ route('admin.index') }}">Ringkasan</a>
            <a class="{{ request()->routeIs('admin.produk') ? 'on' : '' }}" href="{{ route('admin.produk') }}">Produk &amp; Stok</a>
            <a class="{{ request()->routeIs('admin.paket') ? 'on' : '' }}" href="{{ route('admin.paket') }}">Paket &amp; Diskon</a>
            <a class="{{ request()->routeIs('admin.pesanan') ? 'on' : '' }}" href="{{ route('admin.pesanan') }}">Pesanan</a>
            <a class="{{ request()->routeIs('admin.akun') ? 'on' : '' }}" href="{{ route('admin.akun') }}">Akun Pengguna</a>
            <a class="{{ request()->routeIs('admin.laporan') ? 'on' : '' }}" href="{{ route('admin.laporan') }}">Laporan</a>
        @else
            <a class="{{ request()->routeIs('staff.pesanan') ? 'on' : '' }}" href="{{ route('staff.pesanan') }}">Pesanan Masuk</a>
            <a class="{{ request()->routeIs('staff.produk') ? 'on' : '' }}" href="{{ route('staff.produk') }}">Produk &amp; Stok</a>
            <a class="{{ request()->routeIs('staff.paket') ? 'on' : '' }}" href="{{ route('staff.paket') }}">Paket &amp; Diskon</a>
        @endif

        <a style="margin-top:18px;border-top:1px solid #4a3d2e;padding-top:14px" href="{{ route('produk.index') }}">← Ke Katalog Toko</a>
        <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
            @csrf
            <button type="submit" class="btn btn-sm" style="width:100%">Keluar ({{ auth()->user()->name }})</button>
        </form>
    </aside>

    <main>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
