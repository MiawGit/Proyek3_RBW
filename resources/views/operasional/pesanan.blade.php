@extends('operasional.layout')

@section('title', 'Pesanan Masuk')

@section('content')
<div class="admin-head">
    <div>
        <h1>Pesanan Masuk</h1>
        <p class="note">Daftar pembelian yang masuk: siapa pembelinya, kapan, status pembayaran, dan totalnya. Urutan status: Menunggu Pembayaran &rarr; Lunas &rarr; Diproses &rarr; Dikirim &rarr; Selesai.</p>
    </div>
</div>

<form method="GET" class="filter-bar">
    <label>
        <span>Cari nomor / pembeli</span>
        <input type="search" name="q" value="{{ $q }}" placeholder="INV-..., nama, email, telepon">
    </label>
    <label>
        <span>Status</span>
        <select name="status">
            <option value="0">Semua status</option>
            @foreach($statusList as $s)
                <option value="{{ $s->id }}" @selected($filterStatus === $s->id)>{{ $s->nama }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn btn-sm btn-solid">Terapkan</button>
    @if($q !== '' || $filterStatus > 0)
        <a href="{{ route('admin.pesanan') }}" class="btn btn-sm btn-light">Reset</a>
    @endif
</form>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Nomor</th>
                <th>Tanggal Pesan</th>
                <th>Pembeli</th>
                <th>Item</th>
                <th class="r">Total</th>
                <th>Status Pembayaran</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pesananList as $o)
                <tr>
                    <td><strong>{{ $o->nomor_pesanan }}</strong></td>
                    <td>
                        {{ $o->created_at?->format('d M Y H:i') }}
                        @if($o->dibayar_at)
                            <div class="note">dibayar {{ $o->dibayar_at->format('d M Y H:i') }}</div>
                        @endif
                    </td>
                    <td>
                        {{ $o->user?->name ?? $o->nama_penerima }}
                        <div class="note">{{ $o->user?->email }}</div>
                        <div class="note">{{ $o->no_telepon }} · {{ $o->kota }}</div>
                    </td>
                    <td class="note">
                        @foreach($o->items as $item)
                            <div>
                                {{ $item->nama_produk }} &times;{{ $item->qty }}
                                @if($item->is_paket_sale)
                                    <span class="badge">Paket</span>
                                @endif
                            </div>
                        @endforeach
                        <div>{{ $o->items->sum('qty') }} pcs</div>
                    </td>
                    <td class="r">
                        {{ \App\Models\Produk::rupiah($o->total) }}
                        @if($o->nominal_diskon > 0)
                            <div class="note">hemat {{ \App\Models\Produk::rupiah($o->nominal_diskon) }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ in_array($o->status_pesanan_id, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA]) ? 'danger' : ($o->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN ? 'pending' : 'ready') }}">
                            {{ $o->status?->nama }}
                        </span>
                        <div class="note">{{ $o->metode_pembayaran ?: 'Belum dibayar' }}</div>
                        @if($o->nomor_resi)
                            <div class="note">Resi: {{ $o->nomor_resi }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="aksi">
                            <a class="btn btn-sm btn-light" href="{{ route('admin.pesanan.show', $o) }}">Detail</a>
                            @if($o->status_pesanan_id === \App\Models\StatusPesanan::LUNAS)
                                <form method="POST" action="{{ route('admin.pesanan.proses', $o) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-solid">Proses</button>
                                </form>
                            @elseif($o->status_pesanan_id === \App\Models\StatusPesanan::DIPROSES)
                                <form method="POST" action="{{ route('admin.pesanan.kirim', $o) }}" style="display:flex;gap:6px;align-items:center">
                                    @csrf
                                    <input type="text" name="nomor_resi" placeholder="Nomor resi" required style="width:120px">
                                    <button type="submit" class="btn btn-sm btn-solid">Kirim</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="note">Belum ada pesanan yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $pesananList->links() }}
@endsection
