@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Masuk</h1>
        <p class="sub">Selamat datang kembali di Rumah Batik Wijaya</p>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email')<small style="color:var(--danger)">{{ $message }}</small>@enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button class="btn" type="submit">Masuk</button>
        </form>

        <p class="alt">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
</section>
@endsection
