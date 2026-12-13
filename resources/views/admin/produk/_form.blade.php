@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali isian:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<fieldset class="form-section">
    <legend>Identitas Produk</legend>
    <div class="form-grid">
        <div class="field span-2">
            <label>Nama Lengkap <span class="req">*</span></label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $produk->nama_lengkap) }}" required>
            @error('nama_lengkap') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Nama Model</label>
            <input type="text" name="nama_model" value="{{ old('nama_model', $produk->nama_model) }}">
            @error('nama_model') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Ukuran</label>
            <input type="text" name="ukuran" value="{{ old('ukuran', $produk->ukuran) }}" placeholder="contoh: M, L, All Size">
            @error('ukuran') <span class="err">{{ $message }}</span> @enderror
        </div>
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Kategori &amp; Bahan</legend>
    <div class="form-grid">
        <div class="field">
            <label>Seri <span class="req">*</span></label>
            <select name="seri_id" required>
                <option value="">— Pilih Seri —</option>
                @foreach($seriList as $s)
                    <option value="{{ $s->id }}" {{ (int) old('seri_id', $produk->seri_id) === (int) $s->id ? 'selected' : '' }}>{{ $s->nama }}</option>
                @endforeach
            </select>
            @error('seri_id') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Kategori (Jenis) <span class="req">*</span></label>
            <select name="jenis_id" required>
                <option value="">— Pilih Kategori —</option>
                @foreach($jenisList as $j)
                    <option value="{{ $j->id }}" {{ (int) old('jenis_id', $produk->jenis_id) === (int) $j->id ? 'selected' : '' }}>{{ $j->nama }}</option>
                @endforeach
            </select>
            @error('jenis_id') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Motif</label>
            <select name="motif_id">
                <option value="">— Pilih Motif —</option>
                @foreach($motifList as $m)
                    <option value="{{ $m->id }}" {{ (int) old('motif_id', $produk->motif_id) === (int) $m->id ? 'selected' : '' }}>{{ $m->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Bahan Utama</label>
            <select name="bahan_utama_id">
                <option value="">— Pilih Bahan —</option>
                @foreach($bahanList as $b)
                    <option value="{{ $b->id }}" {{ (int) old('bahan_utama_id', $produk->bahan_utama_id) === (int) $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Bahan Kombinasi</label>
            <select name="bahan_kombinasi_id">
                <option value="">— Pilih Bahan —</option>
                @foreach($bahanList as $b)
                    <option value="{{ $b->id }}" {{ (int) old('bahan_kombinasi_id', $produk->bahan_kombinasi_id) === (int) $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                @endforeach
            </select>
        </div>
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Harga &amp; Stok</legend>
    <div class="form-grid">
        <div class="field">
            <label>Harga (Rp) <span class="req">*</span></label>
            <input type="number" name="harga" min="0" value="{{ old('harga', $produk->harga) }}" required>
            @error('harga') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Harga Maks (Rp)</label>
            <input type="number" name="harga_maks" min="0" value="{{ old('harga_maks', $produk->harga_maks) }}">
        </div>
        <div class="field">
            <label>Berat (gram)</label>
            <input type="number" name="berat_g" min="0" value="{{ old('berat_g', $produk->berat_g) }}">
        </div>
        <div class="field">
            <label>Jenis Stok</label>
            <input type="text" name="jenis_stok" value="{{ old('jenis_stok', $produk->jenis_stok) }}" placeholder="contoh: ready, po">
        </div>
        <div class="field">
            <label>Stok (pcs)</label>
            <input type="number" name="stok" min="0" value="{{ old('stok', $produk->stok) }}">
            @error('stok') <span class="err">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label>Status Kesiapan <span class="req">*</span></label>
            <select name="status_kesiapan_id" required>
                @foreach($statusKesiapanList as $sk)
                    <option value="{{ $sk->id }}" {{ (int) old('status_kesiapan_id', $produk->status_kesiapan_id) === (int) $sk->id ? 'selected' : '' }}>{{ $sk->nama }}</option>
                @endforeach
            </select>
            @error('status_kesiapan_id') <span class="err">{{ $message }}</span> @enderror
        </div>
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Ukuran Detail (cm) — opsional</legend>
    <div class="form-grid">
        @php
            $measurements = [
                'lingkar_badan_cm' => 'Lingkar Badan',
                'panjang_baju_cm' => 'Panjang Baju',
                'lingkar_lengan_cm' => 'Lingkar Lengan',
                'lingkar_ketiak_cm' => 'Lingkar Ketiak',
                'panjang_lengan_cm' => 'Panjang Lengan',
                'panjang_samping_cm' => 'Panjang Samping',
                'lingkar_pinggang_cm' => 'Lingkar Pinggang',
                'panjang_rok_cm' => 'Panjang Rok',
                'panjang_scarf_cm' => 'Panjang Scarf',
            ];
        @endphp
        @foreach($measurements as $field => $label)
            <div class="field">
                <label>{{ $label }}</label>
                <input type="number" step="0.1" min="0" name="{{ $field }}" value="{{ old($field, $produk->{$field}) }}">
            </div>
        @endforeach
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Lainnya</legend>
    <div class="form-grid">
        <div class="field span-2">
            <label>URL Sumber</label>
            <input type="url" name="url_sumber" value="{{ old('url_sumber', $produk->url_sumber) }}">
        </div>
        <div class="field span-2">
            <label>Catatan Data</label>
            <input type="text" name="catatan_data" value="{{ old('catatan_data', $produk->catatan_data) }}">
        </div>
    </div>
</fieldset>
