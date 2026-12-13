@extends('layouts.admin')

@section('title', 'Produk')
@section('page-title', 'Manajemen Produk')

@section('content')
<div class="toolbar">
    <form class="inline-form" method="GET" action="{{ route('admin.produk.index') }}">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama produk…">
        <select name="seri">
            <option value="">Semua Seri</option>
            @foreach($seriList as $seri)
                <option value="{{ $seri->id }}" {{ (string) ($filters['seri'] ?? '') === (string) $seri->id ? 'selected' : '' }}>{{ $seri->nama }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filter</button>
    </form>
    <a class="btn btn-primary" href="{{ route('admin.produk.create') }}">+ Tambah Produk</a>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Seri</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Kesiapan</th>
                <th class="ta-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($produk as $p)
                <tr>
                    <td>
                        <div class="t-bold">{{ $p->nama_lengkap }}</div>
                        <div class="t-muted">{{ $p->nama_model }}</div>
                    </td>
                    <td>{{ $p->seri->nama }}</td>
                    <td>{{ $p->jenis->nama }}</td>
                    <td>Rp{{ number_format($p->harga, 0, ',', '.') }}</td>
                    <td>
                        @if($p->stok === null)
                            <span class="t-muted">—</span>
                        @elseif($p->stok === 0)
                            <span class="badge danger">Habis</span>
                        @elseif($p->stok <= 5)
                            <span class="badge warning">{{ $p->stok }}</span>
                        @else
                            <span class="badge ready">{{ $p->stok }}</span>
                        @endif
                    </td>
                    <td>{{ $p->statusKesiapan?->nama ?? '—' }}</td>
                    <td class="ta-right">
                        <a class="btn btn-sm btn-outline" href="{{ route('admin.produk.edit', $p) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('admin.produk.destroy', $p) }}" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Tidak ada produk.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $produk->links() }}
@endsection
