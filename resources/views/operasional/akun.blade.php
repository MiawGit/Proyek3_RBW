@extends('operasional.layout')

@section('title', 'Akun Pengguna')

@section('content')
<div class="admin-head">
    <div>
        <h1>Kelola Akun Pengguna</h1>
        <p class="note">Hanya ada dua peran: <strong>Customer (user)</strong> untuk berbelanja dan <strong>Admin</strong> untuk mengelola toko.</p>
    </div>
</div>

<div class="panel" style="margin-bottom:20px">
    <h2 class="panel-title">Buat Akun Baru</h2>
    <form method="POST" action="{{ route('admin.akun.store') }}" class="row">
        @csrf
        <label style="min-width:180px">
            <span>Nama</span>
            <input type="text" name="name" required maxlength="100">
        </label>
        <label style="min-width:220px">
            <span>Email</span>
            <input type="email" name="email" required maxlength="150">
        </label>
        <label style="min-width:170px">
            <span>Password</span>
            <input type="password" name="password" minlength="8" required>
        </label>
        <label>
            <span>Peran</span>
            <select name="role" required>
                @foreach($daftarRole as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($nilai === \App\Models\User::USER)>{{ $label }}</option>
                @endforeach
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
                <th class="r">Pesanan</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($akunList as $akun)
                @php($formId = 'role-'.$akun->id)
                <tr>
                    <td>{{ $akun->id }}</td>
                    <td>
                        {{ $akun->name }}
                        @if($akun->id === auth()->id())
                            <span class="badge badge-admin">Anda</span>
                        @endif
                    </td>
                    <td>{{ $akun->email }}</td>
                    <td>
                        <select form="{{ $formId }}" name="role">
                            @foreach($daftarRole as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($akun->role === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="r">{{ $akun->pesanan_count }}</td>
                    <td>{{ $akun->created_at?->format('d M Y') }}</td>
                    <td>
                        <div class="aksi">
                            <button form="{{ $formId }}" type="submit" class="btn btn-sm btn-solid">Simpan</button>
                            @if($akun->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.akun.destroy', $akun) }}" onsubmit="return confirm('Hapus akun {{ addslashes($akun->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="note">Belum ada akun.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@foreach($akunList as $akun)
    <form id="role-{{ $akun->id }}" method="POST" action="{{ route('admin.akun.role', $akun) }}">
        @csrf @method('PATCH')
    </form>
@endforeach
@endsection
