<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — Rumah Batik Wijaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Great+Vibes&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="topbar">Selamat datang di <strong>Rumah Batik Wijaya</strong> — Warisan batik nusantara dalam balutan modern</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}">
            <span class="mark">R</span>
            <span class="brand-name">
                <span class="script">Rumah Batik</span>
                <span class="sub">Wijaya</span>
            </span>
        </a>

        <nav class="nav">
            <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
            <a class="nav-link {{ request()->routeIs('produk.*') ? 'active' : '' }}" href="{{ route('produk.index') }}">Katalog</a>

            <div class="dropdown">
                <span class="nav-link">Seri</span>
                <div class="dropdown-menu">
                    @foreach($navSeri as $seri)
                        <a href="{{ route('produk.index', ['seri' => $seri->id]) }}">{{ $seri->nama }}</a>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <span class="nav-link">Kategori</span>
                <div class="dropdown-menu">
                    @foreach($navJenis as $jenis)
                        <a href="{{ route('produk.index', ['jenis' => $jenis->id]) }}">{{ $jenis->nama }}</a>
                    @endforeach
                </div>
            </div>
        </nav>

        <div class="header-actions">
            @auth
                <div class="user-box">
                    <span class="who">{{ auth()->user()->name }}</span>
                    <span class="role-chip">{{ auth()->user()->role }}</span>
                    @if(auth()->user()->isAdmin())
                        <a class="btn btn-sm" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline btn-sm" type="submit">Keluar</button>
                    </form>
                </div>
            @else
                <a class="btn btn-light btn-sm" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn-sm" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
    </div>
</header>

<main>
    @if (session('success'))
        <div class="container" style="margin-top:18px"><div class="alert alert-success">{{ session('success') }}</div></div>
    @endif
    @if (session('error'))
        <div class="container" style="margin-top:18px"><div class="alert alert-danger">{{ session('error') }}</div></div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-top">
            <div class="f-brand">
                <div class="script">Rumah Batik Wijaya</div>
                <div class="sub">by Ratri WK</div>
                <p>Busana batik nusantara dengan sentuhan kontemporer, diwariskan dengan bangga dari Kota Bandung.</p>
            </div>
            <div class="f-col">
                <h4>Koleksi (Seri)</h4>
                <ul>
                    @foreach($navSeri as $seri)
                        <li><a href="{{ route('produk.index', ['seri' => $seri->id]) }}">{{ $seri->nama }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="f-col">
                <h4>Kategori</h4>
                <ul>
                    @foreach($navJenis as $jenis)
                        <li><a href="{{ route('produk.index', ['jenis' => $jenis->id]) }}">{{ $jenis->nama }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="f-col">
                <h4>Kontak</h4>
                <ul>
                    <li>0813 2210 6051</li>
                    <li>022 42832317</li>
                    <li>rumahbatikwijaya@gmail.com</li>
                    <li>Jl. Kotabaru Raya No.28, Ciateul, Kec. Regol, Kota Bandung, Jawa Barat 40252</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} <span class="gold">Rumah Batik Wijaya</span>. Seluruh hak cipta dilindungi.</span>
            <span>Fondasi aplikasi — data master 72 produk.</span>
        </div>
    </div>
</footer>

@stack('scripts')
</body>
</html>
