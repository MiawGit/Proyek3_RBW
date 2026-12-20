@extends('operasional.layout')

@section('title', 'Akun Pengguna')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Kelola Akun Pengguna</h1>
<p class="note" style="margin-bottom:16px">Akun Staff hanya dapat dibuat oleh Admin (BR-13).</p>

<div class="panel" style="margin-bottom:20px">
    <h2 style="font-size:18px;margin-bottom:10px">Buat Akun Baru</h2>
    <form method="POST" action="{{ route($area.'.akun.store') }}" class="row">
        @csrf
        <label>
            <span>Nama</span>
            <input type="text" name="name" required style="padding:7px 10px;border:1px solid #ddd">
        </label>
        <label>
            <span>Email</span>
            <input type="email" name="email" required style="padding:7px 10px;border:1px solid #ddd">
        </label>
        <label>
            <span>Password</span>
            <input type="password" name="password" minlength="8" required style="padding:7px 10px;border:1px solid #ddd">
        </label>
        <label>
            <span>Peran</span>
            <select name="role" required style="padding:7px 10px;border:1px solid #ddd">
                <option value="{{ \App\Models\User::STAFF }}">Staff</option>
                <option value="{{ \App\Models\User::CUSTOMER }}">Customer</option>
                <option value="{{ \App\Models\User::ADMIN }}">Admin</option>
            </select>
        </label>
        <button type="submit" class="btn btn-sm btn-solid">Buat Akun</button>
    </form>
</div>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Dibuat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($akunList as $s)
                <tr>
                    <td>{{ $s->id }}</td>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->email }}</td>
                    <td>
                        <span class="badge {{ $s->role === \App\Models\User::ADMIN ? 'ready' : '' }}">{{ ucfirst($s->role) }}</span>
                    </td>
                    <td>{{ $s->created_at?->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="note">Belum ada akun.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
