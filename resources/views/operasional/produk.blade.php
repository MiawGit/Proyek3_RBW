@extends('operasional.layout')

@section('title', 'Produk & Stok')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Produk &amp; Stok</h1>
<p class="note" style="margin-bottom:14px">
    Ubah harga, stok, status kesiapan, dan jenis stok. Produk berlabel <strong>Populer</strong> tidak dipakai sebagai stok gudang di paket hemat (BR-04).
</p>

<form method="GET" class="row" style="margin-bottom:16px">
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama produk..." style="padding:7px 10px;border:1px solid #ddd;min-width:240px">
    <button type="submit" class="btn btn-sm btn-solid">Cari</button>
    @if($q)<a href="{{ route($area.'.produk') }}" class="btn btn-sm btn-light">Reset</a>@endif
</form>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Series</th>
                <th>Harga (Rp)</th>
                <th>Stok</th>
                <th>Kesiapan</th>
                <th>Jenis Stok</th>
                <th>Populer</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($produkList as $p)
                @php($formId = 'produk-'.$p->id)
                <tr>
                    <td><strong>{{ $p->nama_lengkap }}</strong></td>
                    <td>{{ $p->seri?->nama }}</td>
                    <td><input form="{{ $formId }}" type="number" name="harga" value="{{ $p->harga }}" min="0" style="width:110px;padding:4px 6px;border:1px solid #ddd"></td>
                    <td><input form="{{ $formId }}" type="number" name="stok" value="{{ $p->stok }}" min="0" placeholder="—" style="width:70px;padding:4px 6px;border:1px solid #ddd"></td>
                    <td>
                        <select form="{{ $formId }}" name="status_kesiapan_id" style="padding:4px 6px;border:1px solid #ddd">
                            @foreach($kesiapanList as $k)
                                <option value="{{ $k->id }}" @selected($p->status_kesiapan_id === $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select form="{{ $formId }}" name="jenis_stok" style="padding:4px 6px;border:1px solid #ddd">
                            <option value="Reguler" @selected($p->jenis_stok !== \App\Models\Produk::STOK_LAMA)>Reguler</option>
                            <option value="Stok Lama" @selected($p->jenis_stok === \App\Models\Produk::STOK_LAMA)>Stok Lama (Gudang)</option>
                        </select>
                    </td>
                    <td style="text-align:center">
                        <input form="{{ $formId }}" type="checkbox" name="populer" value="1" @checked($p->populer)>
                    </td>
                    <td><button form="{{ $formId }}" type="submit" class="btn btn-sm btn-solid">Simpan</button></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Form dipisah dari <tr> karena <form> tidak boleh menjadi anak langsung <tr> (HTML invalid). --}}
    @foreach($produkList as $p)
        <form id="produk-{{ $p->id }}" method="POST" action="{{ route($area.'.produk.update', $p) }}">
            @csrf @method('PATCH')
        </form>
    @endforeach
</div>

{{ $produkList->links() }}
@endsection
