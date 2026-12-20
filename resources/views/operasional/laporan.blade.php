@extends('operasional.layout')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="admin-head">
    <div>
        <h1>Laporan Penjualan</h1>
        <p class="note">
            Rekap produk yang terjual pada periode tertentu: kuantitas terjual dan total pemasukan.
            Hanya pesanan terbayar (Lunas, Diproses, Dikirim, Selesai) yang dihitung.
        </p>
    </div>
    <a class="btn btn-sm btn-solid" href="{{ route('admin.laporan', array_filter($filters) + ['export' => 'csv']) }}">Ekspor CSV</a>
</div>

<form method="GET" class="filter-bar">
    <label>
        <span>Dari tanggal</span>
        <input type="date" name="dari" value="{{ $filters['dari'] }}">
    </label>
    <label>
        <span>Sampai tanggal</span>
        <input type="date" name="sampai" value="{{ $filters['sampai'] }}">
    </label>
    <label>
        <span>Kategori</span>
        <select name="jenis_id">
            <option value="0">Semua kategori</option>
            @foreach($jenisList as $j)
                <option value="{{ $j->id }}" @selected($filters['jenis_id'] === $j->id)>{{ $j->nama }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="btn btn-sm btn-solid">Terapkan</button>
    <a class="btn btn-sm btn-light" href="{{ route('admin.laporan', ['dari' => now()->startOfMonth()->format('Y-m-d'), 'sampai' => now()->format('Y-m-d')]) }}">Bulan ini</a>
    <a class="btn btn-sm btn-light" href="{{ route('admin.laporan', ['dari' => now()->subDays(29)->format('Y-m-d'), 'sampai' => now()->format('Y-m-d')]) }}">30 hari</a>
    <a class="btn btn-sm btn-light" href="{{ route('admin.laporan', ['dari' => now()->subDays(6)->format('Y-m-d'), 'sampai' => now()->format('Y-m-d')]) }}">7 hari</a>
</form>

<div class="kpis">
    <div class="kpi">
        <small>Pesanan terbayar</small>
        <b>{{ (int) ($ringkasan->jumlah_pesanan ?? 0) }}</b>
    </div>
    <div class="kpi">
        <small>Total item terjual</small>
        <b>{{ (int) $produkRows->sum('qty') }} pcs</b>
    </div>
    <div class="kpi">
        <small>Total pemasukan (setelah diskon)</small>
        <b>{{ \App\Models\Produk::rupiah((int) ($ringkasan->pemasukan ?? 0)) }}</b>
    </div>
    <div class="kpi">
        <small>Total diskon paket</small>
        <b>{{ \App\Models\Produk::rupiah((int) ($ringkasan->diskon ?? 0)) }}</b>
    </div>
</div>

<div class="panel" style="margin-bottom:18px">
    <h2 class="panel-title">Produk Terjual per Periode</h2>
    <p class="note" style="margin-top:-6px;margin-bottom:14px">
        Periode {{ \Illuminate\Support\Carbon::parse($filters['dari'])->format('d M Y') }}
        s/d {{ \Illuminate\Support\Carbon::parse($filters['sampai'])->format('d M Y') }}.
    </p>

    <div class="tblwrap" style="border:0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="r">Kuantitas Terjual</th>
                    <th class="r">Omzet Sebelum Diskon</th>
                    <th class="r">Pemasukan Setelah Diskon</th>
                </tr>
            </thead>
            <tbody>
                @forelse($produkRows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $row->nama_lengkap }}</strong></td>
                        <td>{{ $row->jenis }}</td>
                        <td class="r">{{ (int) $row->qty }} pcs</td>
                        <td class="r">{{ \App\Models\Produk::rupiah((int) $row->omzet) }}</td>
                        <td class="r">{{ \App\Models\Produk::rupiah((int) round($row->pemasukan ?? 0)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="note">Tidak ada produk terjual pada periode ini.</td></tr>
                @endforelse
            </tbody>
            @if($produkRows->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="3">Total</th>
                        <th class="r">{{ (int) $produkRows->sum('qty') }} pcs</th>
                        <th class="r">{{ \App\Models\Produk::rupiah((int) $produkRows->sum('omzet')) }}</th>
                        <th class="r">{{ \App\Models\Produk::rupiah((int) round($produkRows->sum('pemasukan'))) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Daftar Pesanan Terbayar (maks. 100 terbaru)</h2>
    <div class="tblwrap" style="border:0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nomor</th>
                    <th>Pembeli</th>
                    <th>Status</th>
                    <th class="r">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesananRows as $o)
                    <tr>
                        <td>{{ $o->created_at?->format('d M Y H:i') }}</td>
                        <td><strong>{{ $o->nomor_pesanan }}</strong></td>
                        <td>
                            {{ $o->user?->name ?? $o->nama_penerima }}
                            <div class="note">{{ $o->user?->email }}</div>
                        </td>
                        <td><span class="badge ready">{{ $o->status?->nama }}</span></td>
                        <td class="r">{{ \App\Models\Produk::rupiah($o->total) }}</td>
                        <td class="r"><a class="btn btn-sm btn-light" href="{{ route('admin.pesanan.show', $o) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="note">Belum ada pesanan terbayar pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
