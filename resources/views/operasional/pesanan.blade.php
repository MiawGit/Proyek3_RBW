@extends('operasional.layout')

@section('title', 'Daftar Pesanan')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">{{ $area === 'admin' ? 'Daftar Pesanan' : 'Pesanan Masuk' }}</h1>
<p class="note" style="margin-bottom:16px">
    Urutan: Menunggu Pembayaran → Lunas → Diproses → Dikirim → Selesai. Pesanan hanya dapat diproses setelah Lunas (BR-09).
</p>

<form method="GET" class="row" style="margin-bottom:16px">
    <label>
        <span>Filter Status</span>
        <select name="status" onchange="this.form.submit()">
            <option value="0">Semua Status</option>
            @foreach($statusList as $s)
                <option value="{{ $s->id }}" @selected($filterStatus === $s->id)>{{ $s->nama }}</option>
            @endforeach
        </select>
    </label>
</form>

<div class="tblwrap">
    <table class="tbl">
        <thead>
            <tr>
                <th>Nomor</th>
                <th>Tanggal</th>
                <th>Customer</th>
                <th>Item</th>
                <th class="r">Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pesananList as $o)
                <tr>
                    <td><strong>{{ $o->nomor_pesanan }}</strong></td>
                    <td>{{ $o->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        {{ $o->nama_penerima }}
                        <div class="note">{{ $o->no_telepon }} · {{ $o->kota }}</div>
                    </td>
                    <td class="note">
                        @foreach($o->items as $item)
                            <div>{{ $item->nama_produk }} ×{{ $item->qty }}@if($item->is_paket_sale) (Paket)@endif</div>
                        @endforeach
                    </td>
                    <td class="r">
                        {{ \App\Models\Produk::rupiah($o->total) }}
                        @if($o->nominal_diskon > 0)
                            <div class="note">hemat {{ \App\Models\Produk::rupiah($o->nominal_diskon) }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ in_array($o->status_pesanan_id, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA]) ? 'danger' : 'ready' }}">
                            {{ $o->status?->nama }}
                        </span>
                        @if($o->nomor_resi)
                            <div class="note">{{ $o->nomor_resi }}</div>
                        @endif
                    </td>
                    <td>
                        @if($o->status_pesanan_id === \App\Models\StatusPesanan::LUNAS)
                            <form method="POST" action="{{ route('staff.pesanan.proses', $o) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-solid">Proses</button>
                            </form>
                        @elseif($o->status_pesanan_id === \App\Models\StatusPesanan::DIPROSES)
                            <form method="POST" action="{{ route('staff.pesanan.kirim', $o) }}" style="display:flex;gap:6px;align-items:center">
                                @csrf
                                <input type="text" name="nomor_resi" placeholder="Nomor resi" required style="width:120px;padding:5px 8px;border:1px solid #ddd">
                                <button type="submit" class="btn btn-sm btn-solid">Kirim</button>
                            </form>
                        @elseif($o->status_pesanan_id === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN)
                            <span class="note">menunggu pembayaran (BR-07)</span>
                        @elseif($o->status_pesanan_id === \App\Models\StatusPesanan::DIKIRIM)
                            <span class="note">menunggu konfirmasi customer</span>
                        @else
                            <span class="note">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="note">Belum ada pesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $pesananList->links() }}
@endsection
