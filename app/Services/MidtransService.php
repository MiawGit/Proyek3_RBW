<?php

namespace App\Services;

use App\Models\TokoPesanan;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    public function buatSnapToken(TokoPesanan $pesanan): string
    {
        $host = config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        $respon = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->post("https://{$host}/snap/v1/transactions", [
                'transaction_details' => [
                    'order_id' => $pesanan->kode,
                    'gross_amount' => $pesanan->total,
                ],
                'item_details' => $pesanan->item->map(fn ($i) => [
                    'id' => (string) $i->produk_id,
                    'price' => $i->harga,
                    'quantity' => $i->jumlah,
                    'name' => mb_substr($i->nama, 0, 50),
                ])->all(),
                'customer_details' => [
                    'first_name' => $pesanan->nama_pembeli,
                    'email' => $pesanan->email,
                    'phone' => $pesanan->telepon,
                ],
                'callbacks' => ['finish' => route('toko.selesai', $pesanan)],
            ])
            ->throw();

        return $respon->json('token');
    }

    /** Tanya status langsung ke Midtrans (berguna saat webhook tidak bisa masuk ke localhost). */
    public function cekStatus(TokoPesanan $pesanan): ?array
    {
        $host = config('midtrans.is_production') ? 'api.midtrans.com' : 'api.sandbox.midtrans.com';

        $data = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->get("https://{$host}/v2/{$pesanan->kode}/status")
            ->json();

        // Belum memilih metode bayar = transaksi belum ada di Midtrans.
        return isset($data['transaction_status']) ? $data : null;
    }
}
