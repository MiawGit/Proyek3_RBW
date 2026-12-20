<?php

namespace App\Services;

use App\Models\TokoPesanan;
use App\Support\CaBundle;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    /**
     * Buat transaksi Snap dan kembalikan token + URL halaman pembayaran.
     *
     * @return array{token: string, redirect_url: string}
     */
    public function buatTransaksi(TokoPesanan $pesanan): array
    {
        $this->pastikanServerKey();

        $respon = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->withOptions(array_merge(['timeout' => 25], CaBundle::httpOptions()))
            ->acceptJson()
            ->post($this->urlSnap('/snap/v1/transactions'), [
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
                    'first_name' => mb_substr($pesanan->nama_pembeli, 0, 50),
                    'email' => $pesanan->email,
                    'phone' => $pesanan->telepon,
                ],
                'callbacks' => [
                    'finish' => route('toko.selesai', $pesanan),
                ],
            ])
            ->throw();

        $token = (string) $respon->json('token');

        if ($token === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan snap token.');
        }

        return [
            'token' => $token,
            'redirect_url' => (string) ($respon->json('redirect_url') ?: $this->halamanBayar($token)),
        ];
    }

    /** URL halaman pembayaran Snap (bisa dipakai tanpa client key). */
    public function halamanBayar(string $token): string
    {
        return $this->urlSnap('/snap/v2/vtweb/'.rawurlencode($token));
    }

    /** Tanya status langsung ke Midtrans (berguna saat webhook tidak bisa masuk ke localhost). */
    public function cekStatus(TokoPesanan $pesanan): ?array
    {
        $this->pastikanServerKey();

        $data = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->withOptions(array_merge(['timeout' => 25], CaBundle::httpOptions()))
            ->acceptJson()
            ->get($this->urlApi('/v2/'.rawurlencode($pesanan->kode).'/status'))
            ->json();

        // Belum memilih metode bayar / transaksi tidak ada di Midtrans.
        return isset($data['transaction_status']) ? $data : null;
    }

    private function urlSnap(string $path): string
    {
        $host = config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        return "https://{$host}{$path}";
    }

    private function urlApi(string $path): string
    {
        $host = config('midtrans.is_production') ? 'api.midtrans.com' : 'api.sandbox.midtrans.com';

        return "https://{$host}{$path}";
    }

    private function pastikanServerKey(): void
    {
        if (blank(config('midtrans.server_key'))) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }
    }
}
