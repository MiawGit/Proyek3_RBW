@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Daftar</h1>
        <p class="sub">Buat akun pelanggan untuk mulai berbelanja</p>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="field">
                <label for="name">Nama</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                @error('name')<small style="color:var(--danger)">{{ $message }}</small>@enderror
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                @error('email')<small style="color:var(--danger)">{{ $message }}</small>@enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
                @error('password')<small style="color:var(--danger)">{{ $message }}</small>@enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>

            <button class="btn" type="submit">Daftar</button>
        </form>

        <p class="alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</section>
@endsection
