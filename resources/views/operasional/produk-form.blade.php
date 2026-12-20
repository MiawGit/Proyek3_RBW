@extends('operasional.layout')

@section('title', $judul)

@section('content')
<div class="admin-head">
    <div>
        <h1>{{ $judul }}</h1>
        <p class="note">
            @if($produk->exists)
                Perbarui data produk, harga, stok, dan status kesiapan.
            @else
                Lengkapi data produk baru. Produk langsung tampil di katalog sesuai kategori dan koleksi yang dipilih.
            @endif
        </p>
    </div>
    <a class="btn btn-sm btn-light" href="{{ route('admin.produk') }}">&larr; Kembali ke daftar produk</a>
</div>

@if($produk->exists && $produk->paketItems->isNotEmpty())
    <div class="panel" style="margin-bottom:18px">
        <h2 class="panel-title">Produk ini ada di paket</h2>
        <div class="tblwrap" style="border:0">
            <table class="tbl">
                <thead>
                    <tr><th>Paket</th><th>Qty per paket</th><th>Peran</th></tr>
                </thead>
                <tbody>
                    @foreach($produk->paketItems as $item)
                        <tr>
                            <td>{{ $item->paket?->nama ?? 'Paket dihapus' }}</td>
                            <td>&times;{{ $item->qty }}</td>
                            <td>{{ $item->peran === \App\Models\PaketItem::PERAN_STOK_LAMA ? 'Stok Gudang' : 'Koleksi Baru' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="panel">
    @csrf
    @if($metode !== 'POST')
        @method($metode)
    @endif

    <div class="form-grid">
        <h3>Identitas Produk</h3>

        <label class="field full">
            <span>Nama Lengkap Produk *</span>
            <input type="text" name="nama_lengkap" required maxlength="200" value="{{ old('nama_lengkap', $produk->nama_lengkap) }}" placeholder="Contoh: Blue Grazella Blazer">
        </label>

        <label class="field">
            <span>Nama Model</span>
            <input type="text" name="nama_model" maxlength="80" value="{{ old('nama_model', $produk->nama_model) }}" placeholder="Contoh: Grazella">
        </label>

        <label class="field">
            <span>Ukuran</span>
            <input type="text" name="ukuran" maxlength="12" value="{{ old('ukuran', $produk->ukuran) }}" placeholder="M / L / All Size">
        </label>

        <label class="field">
            <span>Koleksi (Seri) *</span>
            <select name="seri_id" required>
                <option value="">-- Pilih koleksi --</option>
                @foreach($seriList as $s)
                    <option value="{{ $s->id }}" @selected((int) old('seri_id', $produk->seri_id) === $s->id)>{{ $s->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Kategori (Jenis) *</span>
            <select name="jenis_id" required>
                <option value="">-- Pilih kategori --</option>
                @foreach($jenisList as $j)
                    <option value="{{ $j->id }}" @selected((int) old('jenis_id', $produk->jenis_id) === $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Motif</span>
            <select name="motif_id">
                <option value="">-- Tanpa motif --</option>
                @foreach($motifList as $m)
                    <option value="{{ $m->id }}" @selected((int) old('motif_id', $produk->motif_id) === $m->id)>{{ $m->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Bahan Utama</span>
            <select name="bahan_utama_id">
                <option value="">-- Pilih bahan --</option>
                @foreach($bahanList as $b)
                    <option value="{{ $b->id }}" @selected((int) old('bahan_utama_id', $produk->bahan_utama_id) === $b->id)>{{ $b->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Bahan Kombinasi</span>
            <select name="bahan_kombinasi_id">
                <option value="">-- Tidak ada --</option>
                @foreach($bahanList as $b)
                    <option value="{{ $b->id }}" @selected((int) old('bahan_kombinasi_id', $produk->bahan_kombinasi_id) === $b->id)>{{ $b->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Foto Produk (jpg/png/webp, maks 4 MB)</span>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
            <span class="hint">
                @if($produk->exists && $produk->gambar_url)
                    Foto saat ini: <a href="{{ $produk->gambar_url }}" target="_blank" rel="noopener">lihat foto</a>.
                @endif
                Berkas disimpan sebagai <code>{{ $produk->slug ?: 'slug-produk' }}.jpg</code>.
            </span>
        </label>

        <h3>Harga, Stok &amp; Kesiapan</h3>

        <label class="field">
            <span>Harga Jual (Rp) *</span>
            <input type="number" name="harga" required min="0" value="{{ old('harga', $produk->harga) }}">
        </label>

        <label class="field">
            <span>Harga Maksimum (opsional)</span>
            <input type="number" name="harga_maks" min="0" value="{{ old('harga_maks', $produk->harga_maks) }}">
        </label>

        <label class="field">
            <span>Stok (pcs)</span>
            <input type="number" name="stok" min="0" value="{{ old('stok', $produk->stok) }}" placeholder="Kosongkan bila belum dihitung">
        </label>

        <label class="field">
            <span>Berat (gram)</span>
            <input type="number" name="berat_g" min="0" value="{{ old('berat_g', $produk->berat_g) }}">
        </label>

        <label class="field">
            <span>Status Kesiapan *</span>
            <select name="status_kesiapan_id" required>
                @foreach($statusKesiapanList as $k)
                    <option value="{{ $k->id }}" @selected((int) old('status_kesiapan_id', $produk->status_kesiapan_id ?? 1) === $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </label>

        <label class="field">
            <span>Jenis Stok</span>
            <select name="jenis_stok">
                <option value="Reguler" @selected(old('jenis_stok', $produk->jenis_stok) !== \App\Models\Produk::STOK_LAMA)>Reguler</option>
                <option value="Stok Lama" @selected(old('jenis_stok', $produk->jenis_stok) === \App\Models\Produk::STOK_LAMA)>Stok Lama (gudang)</option>
            </select>
        </label>

        <label class="field">
            <span>Label Populer</span>
            <span style="display:flex;align-items:center;gap:8px;padding-top:8px">
                <input type="checkbox" name="populer" value="1" style="width:auto" @checked(old('populer', $produk->populer))>
                <span class="hint">Produk populer tidak dipakai sebagai stok gudang di paket hemat.</span>
            </span>
        </label>

        <label class="field full">
            <span>URL Sumber (opsional)</span>
            <input type="text" name="url_sumber" maxlength="255" value="{{ old('url_sumber', $produk->url_sumber) }}" placeholder="https://...">
        </label>

        <label class="field full">
            <span>Catatan Data</span>
            <input type="text" name="catatan_data" maxlength="255" value="{{ old('catatan_data', $produk->catatan_data) }}">
        </label>

        <h3>Ukuran Badan (opsional)</h3>

        @foreach([
            'lingkar_badan_cm' => 'Lingkar Badan (cm)',
            'panjang_baju_cm' => 'Panjang Baju (cm)',
            'lingkar_lengan_cm' => 'Lingkar Lengan (cm)',
            'lingkar_ketiak_cm' => 'Lingkar Ketiak (cm)',
            'panjang_lengan_cm' => 'Panjang Lengan (cm)',
            'panjang_samping_cm' => 'Panjang Samping (cm)',
            'lingkar_pinggang_cm' => 'Lingkar Pinggang (cm)',
            'panjang_rok_cm' => 'Panjang Rok (cm)',
            'panjang_scarf_cm' => 'Panjang Scarf (cm)',
        ] as $kolom => $label)
            <label class="field">
                <span>{{ $label }}</span>
                <input type="number" step="0.1" min="0" name="{{ $kolom }}" value="{{ old($kolom, $produk->{$kolom}) }}">
            </label>
        @endforeach

        @unless($produk->exists)
            <h3>Tambahkan ke Paket / Katalog Paket (opsional)</h3>

            <label class="field">
                <span>Paket yang sudah ada</span>
                <select name="paket_id">
                    <option value="">-- Tidak dimasukkan ke paket --</option>
                    @foreach($paketList as $paket)
                        <option value="{{ $paket->id }}" @selected((int) old('paket_id') === $paket->id)>
                            {{ $paket->nama }} ({{ $paket->items_count }} produk)
                        </option>
                    @endforeach
                </select>
                <span class="hint">Produk baru akan langsung menjadi anggota paket yang dipilih.</span>
            </label>

            <label class="field">
                <span>Qty produk di paket</span>
                <input type="number" name="paket_qty" min="1" max="20" value="{{ old('paket_qty', 1) }}">
            </label>

            <label class="field">
                <span>Peran dalam paket</span>
                <select name="paket_peran">
                    <option value="{{ \App\Models\PaketItem::PERAN_STOK_BARU }}" @selected(old('paket_peran', \App\Models\PaketItem::PERAN_STOK_BARU) === \App\Models\PaketItem::PERAN_STOK_BARU)>Koleksi Baru</option>
                    <option value="{{ \App\Models\PaketItem::PERAN_STOK_LAMA }}" @selected(old('paket_peran', \App\Models\PaketItem::PERAN_STOK_BARU) === \App\Models\PaketItem::PERAN_STOK_LAMA)>Stok Gudang</option>
                </select>
            </label>
        @endunless
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-solid">{{ $produk->exists ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>
        <a class="btn btn-light" href="{{ route('admin.produk') }}">Batal</a>
    </div>
</form>
@endsection
