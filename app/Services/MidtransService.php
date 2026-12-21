<?php

namespace App\Services;

use App\Models\Pesanan;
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
    public function buatTransaksi(Pesanan $pesanan): array
    {
        $this->pastikanServerKey();

        $pesanan->loadMissing(['items', 'user']);

        $items = $pesanan->items->map(fn ($i) => [
            'id' => (string) ($i->produk_id ?: $i->id),
            'price' => (int) $i->harga_satuan,
            'quantity' => (int) $i->qty,
            'name' => mb_substr((string) $i->nama_produk, 0, 50),
        ])->all();

        // Midtrans mewajibkan jumlah item_details sama dengan gross_amount.
        // Diskon paket dikirim sebagai item bernilai negatif.
        if ((int) $pesanan->nominal_diskon > 0) {
            $items[] = [
                'id' => 'DISKON',
                'price' => -1 * (int) $pesanan->nominal_diskon,
                'quantity' => 1,
                'name' => 'Potongan Paket',
            ];
        }

        $respon = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->withOptions(array_merge(['timeout' => 25], CaBundle::httpOptions()))
            ->acceptJson()
            ->post($this->urlSnap('/snap/v1/transactions'), [
                'transaction_details' => [
                    'order_id' => $pesanan->nomor_pesanan,
                    'gross_amount' => (int) $pesanan->total,
                ],
                'item_details' => $items,
                'customer_details' => [
                    'first_name' => mb_substr((string) $pesanan->nama_penerima, 0, 50),
                    'email' => $pesanan->user?->email ?? '',
                    'phone' => (string) $pesanan->no_telepon,
                ],
                'callbacks' => [
                    'finish' => route('pesanan.selesai', $pesanan),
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
    public function cekStatus(Pesanan $pesanan): ?array
    {
        $this->pastikanServerKey();

        $data = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->withOptions(array_merge(['timeout' => 25], CaBundle::httpOptions()))
            ->acceptJson()
            ->get($this->urlApi('/v2/'.rawurlencode($pesanan->nomor_pesanan).'/status'))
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
