<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin') — Rumah Batik Wijaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <nav class="nav">
            <a class="nav-link" href="{{ route('produk.index') }}">Catalog</a>
            <a class="nav-link" href="{{ route('paket.index') }}">Paket</a>
            <a class="nav-link" href="{{ route('admin.index') }}">Dashboard</a>
        </nav>

        <a class="brand" href="{{ route('admin.index') }}">Rumah Batik Wijaya</a>

        <div class="header-actions">
            <a href="{{ route('produk.index') }}">Lihat Toko</a>
            <span class="note">Admin · {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm" type="submit">Keluar</button>
            </form>
        </div>
    </div>
</header>

<div class="container admin-shell">
    <nav class="admin-nav" aria-label="Menu admin">
        <a class="{{ request()->routeIs('admin.index') ? 'on' : '' }}" href="{{ route('admin.index') }}">Ringkasan</a>
        <a class="{{ request()->routeIs('admin.produk*') ? 'on' : '' }}" href="{{ route('admin.produk') }}">Produk &amp; Stok</a>
        <a class="{{ request()->routeIs('admin.kategori') ? 'on' : '' }}" href="{{ route('admin.kategori') }}">Kategori &amp; Koleksi</a>
        <a class="{{ request()->routeIs('admin.paket*') ? 'on' : '' }}" href="{{ route('admin.paket') }}">Paket &amp; Diskon</a>
        <a class="{{ request()->routeIs('admin.pesanan*') ? 'on' : '' }}" href="{{ route('admin.pesanan') }}">Pesanan Masuk</a>
        <a class="{{ request()->routeIs('admin.akun') ? 'on' : '' }}" href="{{ route('admin.akun') }}">Akun Pengguna</a>
        <a class="{{ request()->routeIs('admin.laporan') ? 'on' : '' }}" href="{{ route('admin.laporan') }}">Laporan Penjualan</a>
    </nav>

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
</div>

<footer class="footer">
    <div class="container footer-bottom">
        <span>&copy; {{ date('Y') }} Rumah Batik Wijaya — Dashboard Admin</span>
        <span><a href="{{ route('produk.index') }}">Kembali ke katalog</a></span>
    </div>
</footer>
</body>
</html>
