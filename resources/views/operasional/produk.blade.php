@extends('operasional.layout')

@section('title', 'Produk & Stok')

@section('content')
<div class="admin-head">
    <div>
        <h1>Produk &amp; Stok</h1>
        <p class="note">Ubah harga/stok langsung di tabel, atau buka halaman ubah untuk data lengkap. Produk berlabel <strong>Populer</strong> tidak dipakai sebagai stok gudang di paket hemat.</p>
    </div>
    <a class="btn btn-sm btn-solid" href="{{ route('admin.produk.create') }}">+ Tambah Produk</a>
</div>

<form method="GET" class="filter-bar">
    <label>
        <span>Cari produk</span>
        <input type="search" name="q" value="{{ $q }}" placeholder="Nama / model / slug">
    </label>
    <label>
        <span>Koleksi (seri)</span>
        <select name="seri">
            <option value="0">Semua seri</option>
            @foreach($seriList as $s)
                <option value="{{ $s->id }}" @selected($filterSeri === $s->id)>{{ $s->nama }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Kategori</span>
        <select name="jenis">
            <option value="0">Semua kategori</option>
            @foreach($jenisList as $j)
                <option value="{{ $j->id }}" @selected($filterJenis === $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn btn-sm btn-solid">Terapkan</button>
    @if($q !== '' || $filterSeri > 0 || $filterJenis > 0)
        <a href="{{ route('admin.produk') }}" class="btn btn-sm btn-light">Reset</a>
    @endif
</form>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Koleksi / Kategori</th>
                <th>Harga (Rp)</th>
                <th>Stok</th>
                <th>Kesiapan</th>
                <th>Jenis Stok</th>
                <th>Populer</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($produkList as $p)
                @php($formId = 'produk-'.$p->id)
                <tr>
                    <td>
                        <div class="produk-cell">
                            @if($p->gambar_url)
                                <img class="media-thumb" src="{{ $p->gambar_url }}" alt="{{ $p->nama_lengkap }}">
                            @endif
                            <div>
                                <strong>{{ $p->nama_lengkap }}</strong>
                                <div class="note">{{ $p->nama_model ?: $p->slug }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        {{ $p->seri?->nama ?? '—' }}
                        <div class="note">{{ $p->jenis?->nama ?? '—' }}</div>
                    </td>
                    <td><input form="{{ $formId }}" type="number" name="harga" value="{{ $p->harga }}" min="0" style="width:110px"></td>
                    <td><input form="{{ $formId }}" type="number" name="stok" value="{{ $p->stok }}" min="0" placeholder="—" style="width:75px"></td>
                    <td>
                        <select form="{{ $formId }}" name="status_kesiapan_id">
                            @foreach($kesiapanList as $k)
                                <option value="{{ $k->id }}" @selected($p->status_kesiapan_id === $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select form="{{ $formId }}" name="jenis_stok">
                            <option value="Reguler" @selected($p->jenis_stok !== \App\Models\Produk::STOK_LAMA)>Reguler</option>
                            <option value="Stok Lama" @selected($p->jenis_stok === \App\Models\Produk::STOK_LAMA)>Stok Lama</option>
                        </select>
                    </td>
                    <td style="text-align:center">
                        <input form="{{ $formId }}" type="checkbox" name="populer" value="1" @checked($p->populer)>
                    </td>
                    <td>
                        <div class="aksi">
                            <button form="{{ $formId }}" type="submit" class="btn btn-sm btn-solid">Simpan</button>
                            <a class="btn btn-sm btn-light" href="{{ route('admin.produk.edit', $p) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.produk.destroy', $p) }}" onsubmit="return confirm('Hapus produk {{ addslashes($p->nama_lengkap) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="note">Tidak ada produk yang cocok dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Form dipisah dari <tr> karena <form> tidak boleh menjadi anak langsung <tr> (HTML invalid). --}}
@foreach($produkList as $p)
    <form id="produk-{{ $p->id }}" method="POST" action="{{ route('admin.produk.update', $p) }}">
        @csrf @method('PATCH')
    </form>
@endforeach

{{ $produkList->links() }}
@endsection
