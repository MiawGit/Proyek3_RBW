@extends('layouts.app')

@section('title', 'Pesanan '.$pesanan->kode)

@section('content')
<section class="section">
    <div class="container" style="max-width:820px">
        <div class="section-head">
            <span class="eyebrow">Detail Pesanan</span>
            <h2>{{ $pesanan->kode }}</h2>
            <div class="rule"></div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="auth-card" style="max-width:none">
            <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap">
                <div>
                    <p style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted)">Status pembayaran</p>
                    <p style="font-size:22px;font-weight:600;margin-top:4px">
                        <span class="badge {{ $pesanan->status === 'dibayar' ? 'ready' : 'pending' }}">
                            {{ \App\Support\StatusPembayaran::label($pesanan->status) }}
                        </span>
                    </p>
                </div>
                <div style="text-align:right">
                    <p style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted)">Total</p>
                    <p style="font-size:24px;font-weight:600;color:var(--gold-dark)">Rp{{ number_format($pesanan->total, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="spec" style="margin-top:22px">
                <h3>Rincian Produk</h3>
                <table>
                    @foreach($pesanan->item as $i)
                        <tr>
                            <td>{{ $i->nama }}</td>
                            <td style="text-align:right">
                                {{ $i->jumlah }} &times; Rp{{ number_format($i->harga, 0, ',', '.') }}
                                = <strong>Rp{{ number_format($i->harga * $i->jumlah, 0, ',', '.') }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 24px;margin-top:18px;font-size:14px">
                <div><span style="color:var(--muted)">Nama pembeli</span><br><strong>{{ $pesanan->nama_pembeli }}</strong></div>
                <div><span style="color:var(--muted)">Email</span><br><strong>{{ $pesanan->email }}</strong></div>
                <div><span style="color:var(--muted)">No. HP</span><br><strong>{{ $pesanan->telepon }}</strong></div>
                <div><span style="color:var(--muted)">Metode bayar</span><br><strong>{{ $pesanan->metode_bayar ?: '-' }}</strong></div>
                @if($pesanan->dibayar_pada)
                    <div><span style="color:var(--muted)">Dibayar pada</span><br><strong>{{ $pesanan->dibayar_pada->format('d M Y H:i') }}</strong></div>
                @endif
            </div>

            @if($pesanan->status === 'menunggu')
                @php
                    $clientKey = (string) config('midtrans.client_key');
                    $clientKeyValid = $clientKey !== '' && (config('midtrans.is_production')
                        ? str_starts_with($clientKey, 'Mid-client-')
                        : str_starts_with($clientKey, 'SB-Mid-client-'));
                @endphp

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:24px">
                    @if($pesanan->snap_token && $clientKeyValid)
                        <button id="bayar" class="btn" type="button">Bayar Sekarang</button>
                    @endif

                    @if($pesanan->snap_url)
                        <a class="btn {{ $clientKeyValid ? 'btn-outline' : '' }}" href="{{ $pesanan->snap_url }}">
                            Buka Halaman Pembayaran
                        </a>
                    @endif

                    <a class="btn btn-light" href="{{ route('toko.selesai', $pesanan) }}">Cek Status</a>

                    <form method="POST" action="{{ route('toko.bayar-ulang', $pesanan) }}">
                        @csrf
                        <button class="btn btn-light" type="submit">Buat Ulang Pembayaran</button>
                    </form>
                </div>

                @if(! $clientKeyValid)
                    <p style="font-size:12px;color:var(--muted);margin-top:12px">
                        Popup Snap membutuhkan Sandbox Client Key. Untuk sementara gunakan tombol
                        <strong>Buka Halaman Pembayaran</strong>.
                    </p>
                @endif

                @if($pesanan->snap_token && $clientKeyValid)
                    @push('scripts')
                        <script src="https://{{ config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com' }}/snap/snap.js"
                                data-client-key="{{ config('midtrans.client_key') }}"></script>
                        <script>
                            const selesai = () => location.href = @json(route('toko.selesai', $pesanan));
                            document.getElementById('bayar').addEventListener('click', () => {
                                snap.pay(@json($pesanan->snap_token), {
                                    onSuccess: selesai,
                                    onPending: selesai,
                                    onError: selesai,
                                });
                            });
                        </script>
                    @endpush
                @endif
            @elseif($pesanan->status === 'dibayar')
                <div class="alert alert-success" style="margin-top:22px">
                    Pembayaran sudah diterima. Pesanan akan segera diproses.
                </div>
            @endif

            <div style="margin-top:24px">
                <a class="btn btn-outline btn-sm" href="{{ route('toko.index') }}">&larr; Kembali ke Toko</a>
            </div>
        </div>
    </div>
</section>
@endsection
