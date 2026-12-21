@extends('layouts.app')

@section('title', 'Pembayaran '.$pesanan->nomor_pesanan)

@section('content')
@php
    $statusId = (int) $pesanan->status_pesanan_id;
    $menunggu = $statusId === \App\Models\StatusPesanan::MENUNGGU_PEMBAYARAN;
    $dibatalkan = in_array($statusId, [\App\Models\StatusPesanan::DIBATALKAN, \App\Models\StatusPesanan::KEDALUWARSA], true);
    $labelStatus = $pesanan->status?->nama ?? ($menunggu ? 'Menunggu Pembayaran' : 'Status');
@endphp

<section class="toko-section">
    <div class="container" style="max-width:820px">
        <div class="section-head">
            <span class="eyebrow">Detail Pesanan</span>
            <h2>{{ $pesanan->nomor_pesanan }}</h2>
            <div class="rule"></div>
        </div>

        <div class="auth-card order-card">
            <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap">
                <div>
                    <p style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted)">Status pembayaran</p>
                    <p style="font-size:22px;font-weight:600;margin-top:4px">
                        <span class="badge {{ $menunggu ? 'pending' : ($dibatalkan ? 'danger' : 'ready') }}">
                            {{ $labelStatus }}
                        </span>
                    </p>
                </div>
                <div style="text-align:right">
                    <p style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted)">Total</p>
                    <p style="font-size:24px;font-weight:600;color:var(--gold-dark)">{{ \App\Models\Produk::rupiah($pesanan->total) }}</p>
                </div>
            </div>

            <div class="spec" style="margin-top:22px">
                <h3>Rincian Produk</h3>
                <table>
                    @foreach($pesanan->items as $item)
                        <tr>
                            <td>
                                {{ $item->nama_produk }}
                                @if($item->is_paket_sale)
                                    <span class="note">(Paket{{ $item->nama_paket ? ' '.$item->nama_paket : '' }})</span>
                                @endif
                            </td>
                            <td style="text-align:right">
                                {{ $item->qty }} &times; {{ \App\Models\Produk::rupiah($item->harga_satuan) }}
                                = <strong>{{ \App\Models\Produk::rupiah($item->subtotal) }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>

            @if($pesanan->nominal_diskon > 0)
                <div class="sum-row disc" style="margin-top:12px">
                    <span>Potongan Paket ({{ $pesanan->persen_diskon }}%)</span>
                    <span>&minus; {{ \App\Models\Produk::rupiah($pesanan->nominal_diskon) }}</span>
                </div>
            @endif

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px 24px;margin-top:18px;font-size:14px">
                <div><span style="color:var(--muted)">Nama penerima</span><br><strong>{{ $pesanan->nama_penerima }}</strong></div>
                <div><span style="color:var(--muted)">Email</span><br><strong>{{ $pesanan->user?->email ?? '-' }}</strong></div>
                <div><span style="color:var(--muted)">No. HP</span><br><strong>{{ $pesanan->no_telepon }}</strong></div>
                <div><span style="color:var(--muted)">Metode bayar</span><br><strong>{{ $pesanan->metode_pembayaran ?: '-' }}</strong></div>
                <div style="grid-column:1 / -1"><span style="color:var(--muted)">Alamat pengiriman</span><br><strong>{{ $pesanan->alamat }}, {{ $pesanan->kota }} {{ $pesanan->kode_pos }}</strong></div>
                @if($pesanan->catatan)
                    <div style="grid-column:1 / -1"><span style="color:var(--muted)">Catatan</span><br><strong>{{ $pesanan->catatan }}</strong></div>
                @endif
                @if($pesanan->dibayar_at)
                    <div><span style="color:var(--muted)">Dibayar pada</span><br><strong>{{ $pesanan->dibayar_at->format('d M Y H:i') }}</strong></div>
                @endif
                @if($pesanan->nomor_resi)
                    <div><span style="color:var(--muted)">Nomor resi</span><br><strong>{{ $pesanan->nomor_resi }}</strong></div>
                @endif
            </div>

            @if($menunggu)
                @if(! empty($snapError))
                    <div class="alert alert-danger" style="margin-top:20px">{{ $snapError }}</div>
                @endif

                <p class="note" style="margin-top:20px">
                    Batas waktu pembayaran hingga
                    <strong>{{ $pesanan->batas_bayar_at?->format('d M Y H:i') }}</strong>.
                    Pembayaran diproses aman oleh Midtrans.
                </p>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                    @if($pesanan->snap_token && $clientKeyValid)
                        <button id="bayar" class="btn btn-solid" type="button">Bayar Sekarang</button>
                    @endif

                    @if($pesanan->snap_url)
                        <a class="btn {{ $pesanan->snap_token && $clientKeyValid ? 'btn-light' : 'btn-solid' }}" href="{{ $pesanan->snap_url }}">
                            Buka Halaman Pembayaran
                        </a>
                    @endif

                    <a class="btn btn-light" href="{{ route('pesanan.selesai', $pesanan) }}">Cek Status</a>

                    <form method="POST" action="{{ route('pesanan.snap', $pesanan) }}">
                        @csrf
                        <button class="btn btn-light" type="submit">Perbarui Pembayaran</button>
                    </form>
                </div>

                @if($pesanan->snap_token && ! $clientKeyValid)
                    <p class="note" style="margin-top:12px">
                        Popup Snap membutuhkan Sandbox Client Key. Sementara ini gunakan tombol
                        <strong>Buka Halaman Pembayaran</strong>.
                    </p>
                @endif

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                    <form method="POST" action="{{ route('pesanan.kedaluwarsa', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">Simulasikan Batas Waktu Terlewati</button>
                    </form>
                    <form method="POST" action="{{ route('pesanan.batalkan', $pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-light btn-sm">Batalkan Pesanan</button>
                    </form>
                </div>
            @elseif($statusId === \App\Models\StatusPesanan::LUNAS)
                <div class="alert alert-success" style="margin-top:22px">
                    Pembayaran sudah diterima. Pesanan akan segera diproses.
                </div>
            @elseif(in_array($statusId, [\App\Models\StatusPesanan::DIPROSES, \App\Models\StatusPesanan::DIKIRIM, \App\Models\StatusPesanan::SELESAI], true))
                <div class="alert alert-success" style="margin-top:22px">
                    Pembayaran sudah diterima. Status pesanan saat ini: {{ $labelStatus }}.
                </div>
            @else
                <div class="alert alert-danger" style="margin-top:22px">
                    Pesanan ini {{ strtolower($labelStatus) }}. Stok produk telah dikembalikan.
                </div>
            @endif

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
                <a class="btn btn-outline btn-sm" href="{{ route('pesanan.index') }}">&larr; Kembali ke Pesanan Saya</a>
                @if(! $menunggu)
                    <a class="btn btn-light btn-sm" href="{{ route('produk.index') }}">Belanja Katalog</a>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @if($menunggu && $pesanan->snap_token && $clientKeyValid)
        <script src="https://{{ config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com' }}/snap/snap.js"
                data-client-key="{{ config('midtrans.client_key') }}"></script>
        <script>
            const tombolBayar = document.getElementById('bayar');
            if (tombolBayar) {
                tombolBayar.addEventListener('click', function () {
                    const selesai = () => { window.location.href = @json(route('pesanan.selesai', $pesanan)); };
                    snap.pay(@json($pesanan->snap_token), {
                        onSuccess: selesai,
                        onPending: selesai,
                        onError: selesai,
                    });
                });
            }
        </script>
    @endif
@endpush
