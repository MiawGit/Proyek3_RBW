@extends('layouts.admin')

@section('title', 'Pengguna')
@section('page-title', 'Kelola Pengguna')

@section('content')
<div class="toolbar">
    <form class="inline-form" method="GET" action="{{ route('admin.pengguna.index') }}">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / email…">
        <button class="btn" type="submit">Cari</button>
    </form>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr><th>Nama</th><th>Email</th><th>Role</th><th class="ta-right">Ubah Role</th></tr>
        </thead>
        <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge {{ $u->isAdmin() ? 'ready' : 'pending' }}">{{ $u->role }}</span></td>
                    <td class="ta-right">
                        @if(auth()->user()->is($u))
                            <span class="t-muted">Akun Anda</span>
                        @else
                            <form class="inline-form" method="POST" action="{{ route('admin.pengguna.role', $u) }}">
                                @csrf
                                @method('PATCH')
                                <select name="role">
                                    <option value="user" {{ $u->isUser() ? 'selected' : '' }}>user</option>
                                    <option value="admin" {{ $u->isAdmin() ? 'selected' : '' }}>admin</option>
                                </select>
                                <button class="btn btn-sm" type="submit">Simpan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">Tidak ada pengguna.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $users->links() }}
@endsection
