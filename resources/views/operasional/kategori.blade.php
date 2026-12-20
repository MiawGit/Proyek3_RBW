@extends('operasional.layout')

@section('title', 'Kategori & Koleksi')

@section('content')
<div class="admin-head">
    <div>
        <h1>Kategori &amp; Koleksi</h1>
        <p class="note">Kategori (jenis) dan koleksi (seri) dipakai sebagai pilihan saat menambah produk. Data yang sudah dipakai produk tidak bisa dihapus.</p>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title">Kategori Produk</h2>

        <form method="POST" action="{{ route('admin.jenis.store') }}" class="row" style="margin-bottom:16px">
            @csrf
            <label style="flex:1;min-width:180px">
                <span>Nama kategori baru</span>
                <input type="text" name="nama" required maxlength="60" placeholder="Contoh: Kebaya">
            </label>
            <button type="submit" class="btn btn-sm btn-solid">Tambah Kategori</button>
        </form>

        <div class="tblwrap" style="border:0">
            <table class="tbl">
                <thead>
                    <tr><th>Kategori</th><th class="r">Jumlah Produk</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($jenisList as $j)
                        <tr>
                            <td>{{ $j->nama }}</td>
                            <td class="r">{{ $j->produk_count }}</td>
                            <td class="r">
                                @if($j->produk_count === 0)
                                    <form method="POST" action="{{ route('admin.jenis.destroy', $j) }}" onsubmit="return confirm('Hapus kategori {{ addslashes($j->nama) }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                @else
                                    <span class="note">dipakai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="note">Belum ada kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Koleksi (Seri)</h2>

        <form method="POST" action="{{ route('admin.seri.store') }}" class="row" style="margin-bottom:16px">
            @csrf
            <label style="flex:1;min-width:180px">
                <span>Nama koleksi baru</span>
                <input type="text" name="nama" required maxlength="60" placeholder="Contoh: Parang Klasik">
            </label>
            <button type="submit" class="btn btn-sm btn-solid">Tambah Koleksi</button>
        </form>

        <div class="tblwrap" style="border:0">
            <table class="tbl">
                <thead>
                    <tr><th>Koleksi</th><th class="r">Jumlah Produk</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($seriList as $s)
                        <tr>
                            <td>{{ $s->nama }}</td>
                            <td class="r">{{ $s->produk_count }}</td>
                            <td class="r">
                                @if($s->produk_count === 0)
                                    <form method="POST" action="{{ route('admin.seri.destroy', $s) }}" onsubmit="return confirm('Hapus koleksi {{ addslashes($s->nama) }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                @else
                                    <span class="note">dipakai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="note">Belum ada koleksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
