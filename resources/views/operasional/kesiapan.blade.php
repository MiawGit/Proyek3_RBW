@extends('operasional.layout')

@section('title', 'Kesiapan Jual')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Kesiapan Jual Produk</h1>
<p class="note" style="margin-bottom:16px">
    Perbarui status sesuai kondisi fisik barang (BR-01). Perubahan harga, stok, dan paket hanya oleh Admin (BR-12).
</p>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Jenis</th>
                <th>Katalog</th>
                <th class="r">Stok</th>
                <th>Status Kesiapan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($produkList as $p)
                <tr>
                    <td>{{ $p->nama_lengkap }}</td>
                    <td>{{ $p->jenis?->nama }}</td>
                    <td>{{ $p->sale ? 'Paket Sale' : 'Reguler' }}</td>
                    <td class="r">{{ $p->stok ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('staff.kesiapan.update', $p) }}" style="display:flex;gap:6px;align-items:center">
                            @csrf @method('PATCH')
                            <select name="status_kesiapan_id" onchange="this.form.submit()" style="padding:5px 8px;border:1px solid #ddd">
                                @foreach($kesiapanList as $k)
                                    <option value="{{ $k->id }}" @selected($p->status_kesiapan_id === $k->id)>{{ $k->nama }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{ $produkList->links() }}
@endsection
