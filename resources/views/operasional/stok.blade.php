@extends('operasional.layout')

@section('title', 'Laporan Stok')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Laporan Stok Produk</h1>
<p class="note" style="margin-bottom:16px">Tampilan baca saja untuk Staff. Perubahan harga, stok, dan paket hanya oleh Admin (BR-12).</p>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Series</th>
                <th class="r">Harga</th>
                <th class="r">Stok</th>
                <th>Kesiapan</th>
                <th>Kategori Paket</th>
            </tr>
        </thead>
        <tbody>
            @foreach($produkList as $p)
                <tr>
                    <td>{{ $p->nama_lengkap }}</td>
                    <td>{{ $p->seri?->nama }}</td>
                    <td class="r">{{ \App\Models\Produk::rupiah($p->harga) }}</td>
                    <td class="r">{{ $p->stok ?? '—' }}</td>
                    <td>{{ $p->statusKesiapan?->nama }}</td>
                    <td>{{ $p->sale ? 'Paket Sale' : ($p->populer ? 'Populer' : 'Reguler') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{ $produkList->links() }}
@endsection
