<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Catalog') — Rumah Batik Wijaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <nav class="nav">
            <div class="dropdown">
                <a class="nav-link {{ request()->routeIs('produk.*') ? 'active' : '' }}" href="{{ route('produk.index') }}">Catalog</a>
                <div class="dropdown-menu">
                    @foreach($navSeri as $seri)
                        <a href="{{ route('produk.index', ['seri' => $seri->id]) }}">{{ $seri->nama }}</a>
                    @endforeach
                    <a href="{{ route('produk.index') }}">View All</a>
                </div>
            </div>
            <div class="dropdown">
                <span class="nav-link" tabindex="0">Categories</span>
                <div class="dropdown-menu">
                    @foreach($navJenis as $jenis)
                        <a href="{{ route('produk.index', ['jenis' => $jenis->id]) }}">{{ $jenis->nama }}</a>
                    @endforeach
                </div>
            </div>
            <a class="nav-link {{ request()->routeIs('paket.*') ? 'active' : '' }}" href="{{ route('paket.index') }}">Paket</a>
            <div class="dropdown">
                <span class="nav-link" tabindex="0">Information</span>
                <div class="dropdown-menu">
                    @foreach(['how-to-buy' => 'How to Buy', 'faq' => 'FAQ', 'product-return-policy' => 'Product Return Policy', 'privacy-policy' => 'Privacy Policy'] as $hal => $label)
                        <a href="{{ rtrim(config('mitra.website'), '/') }}/{{ $hal }}/">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </nav>

        <a class="brand" href="{{ route('produk.index') }}">Rumah Batik Wijaya</a>

        <div class="header-actions">
            <a href="{{ config('mitra.website') }}">Website utama</a>
            <a class="cart-pill {{ request()->routeIs('keranjang.*') ? 'active' : '' }}" href="{{ route('keranjang.index') }}">
                Keranjang <b data-header-qty>{{ $navKeranjang['total_qty'] }}</b>
            </a>
            @auth
                @if(auth()->user()->hasRole(\App\Models\User::ADMIN))
                    <a href="{{ route('admin.index') }}">Admin</a>
                @elseif(auth()->user()->hasRole(\App\Models\User::STAFF))
                    <a href="{{ route('staff.index') }}">Staff</a>
                @endif
                <a href="{{ route('pesanan.index') }}">Pesanan Saya</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm" type="submit">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('register') }}">Daftar</a>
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
    @if ($errors->any())
        <div class="container" style="margin-top:18px">
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-top">
            <div class="f-brand">
                <div class="script">Rumah Batik Wijaya</div>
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
            <span><a href="{{ config('mitra.website') }}">rumahbatikwijaya.co.id</a></span>
        </div>
    </div>
</footer>

<div id="toast-bar" class="toast-bar" aria-live="polite"></div>

@stack('scripts')
</body>
</html>
