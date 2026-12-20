@extends('operasional.layout')

@section('title', 'Paket & Diskon')

@section('content')
<h1 style="font-size:26px;margin-bottom:8px">Paket Hemat &amp; Diskon</h1>
<p class="note" style="margin-bottom:16px">
    Paket menggabungkan koleksi baru (<strong>stok baru</strong>) dengan pilihan gudang (<strong>stok lama</strong>).
    Harga jual dihitung dari harga normal dikurangi diskon, atau memakai harga paket khusus bila diisi (BR-05, BR-06).
</p>

<div class="panel" style="margin-bottom:20px">
    <h2 style="font-size:18px;margin-bottom:10px">Buat Paket Baru</h2>
    <form method="POST" action="{{ route($area.'.paket.store') }}" class="row">
        @csrf
        <label>
            <span>Nama Paket</span>
            <input type="text" name="nama" required maxlength="150" style="padding:7px 10px;border:1px solid #ddd;min-width:200px">
        </label>
        <label>
            <span>Diskon (%)</span>
            <input type="number" name="persen_diskon" min="0" max="95" step="0.5" value="0" style="width:100px;padding:6px 8px;border:1px solid #ddd">
        </label>
        <label>
            <span>Harga Paket (opsional)</span>
            <input type="number" name="harga_paket" min="0" placeholder="—" style="width:140px;padding:6px 8px;border:1px solid #ddd">
        </label>
        <label style="flex:1;min-width:240px">
            <span>Deskripsi</span>
            <input type="text" name="deskripsi" maxlength="1000" placeholder="Contoh: 1 koleksi baru + 1 stok gudang" style="padding:7px 10px;border:1px solid #ddd">
        </label>
        <label>
            <span>Aktif</span>
            <input type="checkbox" name="aktif" value="1" checked>
        </label>
        <button type="submit" class="btn btn-sm btn-solid">Simpan Paket</button>
    </form>
</div>

@forelse($paketList as $paket)
    <div class="panel" style="margin-bottom:18px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px">
            <div>
                <h2 style="font-size:18px;margin-bottom:4px">
                    {{ $paket->nama }}
                    <span class="badge {{ $paket->aktif ? 'ready' : 'danger' }}">{{ $paket->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                </h2>
                <div class="note">
                    Harga normal {{ \App\Models\Produk::rupiah($paket->harga_normal) }}
                    → jual <strong>{{ \App\Models\Produk::rupiah($paket->harga_jual) }}</strong>
                    @if($paket->nominal_diskon > 0)
                        · hemat {{ $paket->persen_hemat }}%
                    @endif
                    @if($paket->stok_tersedia !== null)
                        · tersedia {{ $paket->stok_tersedia }} paket
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route($area.'.paket.destroy', $paket) }}" onsubmit="return confirm('Hapus paket ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">Hapus Paket</button>
            </form>
        </div>

        <form method="POST" action="{{ route($area.'.paket.update', $paket) }}" class="row" style="margin-bottom:16px">
            @csrf @method('PATCH')
            <label>
                <span>Nama</span>
                <input type="text" name="nama" value="{{ $paket->nama }}" required maxlength="150" style="padding:7px 10px;border:1px solid #ddd;min-width:180px">
            </label>
            <label>
                <span>Diskon (%)</span>
                <input type="number" name="persen_diskon" value="{{ (float) $paket->persen_diskon }}" min="0" max="95" step="0.5" style="width:100px;padding:6px 8px;border:1px solid #ddd">
            </label>
            <label>
                <span>Harga Paket</span>
                <input type="number" name="harga_paket" value="{{ $paket->harga_paket }}" min="0" placeholder="—" style="width:130px;padding:6px 8px;border:1px solid #ddd">
            </label>
            <label style="flex:1;min-width:220px">
                <span>Deskripsi</span>
                <input type="text" name="deskripsi" value="{{ $paket->deskripsi }}" maxlength="1000" style="padding:7px 10px;border:1px solid #ddd">
            </label>
            <label>
                <span>Aktif</span>
                <input type="checkbox" name="aktif" value="1" @checked($paket->aktif)>
            </label>
            <button type="submit" class="btn btn-sm btn-solid">Perbarui</button>
        </form>

        <div class="tblwrap" style="margin-bottom:14px">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Peran</th>
                        <th>Harga</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paket->items as $item)
                        <tr>
                            <td>{{ $item->produk?->nama_lengkap ?? 'Produk dihapus' }}</td>
                            <td>×{{ $item->qty }}</td>
                            <td>
                                <span class="badge">{{ $item->peran === \App\Models\PaketItem::PERAN_STOK_LAMA ? 'Stok Gudang' : 'Koleksi Baru' }}</span>
                            </td>
                            <td>{{ \App\Models\Produk::rupiah((int) ($item->produk?->harga ?? 0) * $item->qty) }}</td>
                            <td class="r">
                                <form method="POST" action="{{ route($area.'.paket.item.destroy', [$paket, $item]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Keluarkan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="note">Paket masih kosong. Tambahkan produk di bawah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route($area.'.paket.item.store', $paket) }}" class="row">
            @csrf
            <label style="flex:1;min-width:260px">
                <span>Tambah Produk</span>
                <select name="produk_id" required style="padding:7px 10px;border:1px solid #ddd">
                    <option value="">-- Pilih produk --</option>
                    @foreach($semuaProduk as $kp)
                        <option value="{{ $kp->id }}">
                            {{ $kp->nama_lengkap }} · {{ \App\Models\Produk::rupiah($kp->harga) }}
                            @if($kp->jenis_stok === \App\Models\Produk::STOK_LAMA) (stok lama) @endif
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Qty</span>
                <input type="number" name="qty" value="1" min="1" max="20" required style="width:80px;padding:6px 8px;border:1px solid #ddd">
            </label>
            <label>
                <span>Peran</span>
                <select name="peran" required style="padding:7px 10px;border:1px solid #ddd">
                    <option value="{{ \App\Models\PaketItem::PERAN_STOK_BARU }}">Koleksi Baru</option>
                    <option value="{{ \App\Models\PaketItem::PERAN_STOK_LAMA }}">Stok Gudang</option>
                </select>
            </label>
            <button type="submit" class="btn btn-sm btn-solid">Tambah ke Paket</button>
        </form>
    </div>
@empty
    <div class="panel">
        <p class="note">Belum ada paket. Buat paket pertama lewat form di atas.</p>
    </div>
@endforelse
@endsection
