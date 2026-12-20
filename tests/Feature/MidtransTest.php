<?php

namespace Tests\Feature;

use App\Models\TokoPesanan;
use App\Models\TokoProduk;
use App\Support\StatusPembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.server_key' => 'SB-Mid-server-tes',
            'midtrans.client_key' => 'SB-Mid-client-tes',
            'midtrans.signature_key' => 'SB-Mid-server-tes',
            'midtrans.is_production' => false,
        ]);
    }

    private function produk(int $stok = 5): TokoProduk
    {
        return TokoProduk::create([
            'slug' => 'produk-tes',
            'nama' => 'Produk Tes',
            'jenis' => 'Blouse',
            'seri' => 'Pastel',
            'harga' => 375000,
            'berat_g' => 500,
            'ukuran' => 'L',
            'stok' => $stok,
        ]);
    }

    private function pesanan(TokoProduk $produk, int $jumlah = 1): TokoPesanan
    {
        $pesanan = TokoPesanan::create([
            'kode' => 'RBW-TEST-0001',
            'nama_pembeli' => 'Pembeli Tes',
            'email' => 'pembeli@example.com',
            'telepon' => '08123456789',
            'total' => $produk->harga * $jumlah,
            'status' => StatusPembayaran::MENUNGGU,
        ]);

        $pesanan->item()->create([
            'produk_id' => $produk->id,
            'nama' => $produk->nama,
            'harga' => $produk->harga,
            'jumlah' => $jumlah,
        ]);

        return $pesanan;
    }

    private function notifikasi(TokoPesanan $pesanan, array $ubah = []): array
    {
        $data = array_merge([
            'order_id' => $pesanan->kode,
            'status_code' => '200',
            'gross_amount' => number_format($pesanan->total, 2, '.', ''),
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ], $ubah);

        $data['signature_key'] = hash(
            'sha512',
            $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.signature_key'),
        );

        return $data;
    }

    public function test_checkout_membuat_pesanan_dan_snap_token(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-tes',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-tes',
            ], 201),
        ]);

        $produk = $this->produk();

        $response = $this->post(route('toko.bayar', $produk), [
            'nama_pembeli' => 'Pembeli Tes',
            'email' => 'pembeli@example.com',
            'telepon' => '08123456789',
            'jumlah' => 2,
        ]);

        $pesanan = TokoPesanan::firstOrFail();

        $response->assertRedirect(route('toko.pesanan', $pesanan));

        $this->assertSame('snap-token-tes', $pesanan->snap_token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-tes', $pesanan->snap_url);
        $this->assertSame(750000, $pesanan->total);
        $this->assertDatabaseHas('toko_pesanan_item', [
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'jumlah' => 2,
        ]);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/snap/v1/transactions')
            && $request['transaction_details']['gross_amount'] === 750000);
    }

    public function test_webhook_valid_menandai_dibayar_dan_mengurangi_stok(): void
    {
        $produk = $this->produk(5);
        $pesanan = $this->pesanan($produk, 2);

        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan))
            ->assertOk()
            ->assertJson(['message' => 'ok']);

        $this->assertSame(StatusPembayaran::DIBAYAR, $pesanan->fresh()->status);
        $this->assertNotNull($pesanan->fresh()->dibayar_pada);
        $this->assertSame(3, $produk->fresh()->stok);

        // Notifikasi ganda tidak boleh mengurangi stok dua kali.
        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan))->assertOk();
        $this->assertSame(3, $produk->fresh()->stok);
    }

    public function test_webhook_signature_salah_ditolak(): void
    {
        $produk = $this->produk();
        $pesanan = $this->pesanan($produk);
        $data = $this->notifikasi($pesanan);
        $data['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('midtrans.notifikasi'), $data)->assertStatus(403);

        $this->assertSame(StatusPembayaran::MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_webhook_nominal_tidak_cocok_ditolak(): void
    {
        $produk = $this->produk();
        $pesanan = $this->pesanan($produk);

        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan, [
            'gross_amount' => '1.00',
        ]))->assertStatus(422);

        $this->assertSame(StatusPembayaran::MENUNGGU, $pesanan->fresh()->status);
    }

    public function test_cek_status_dari_midtrans_menandai_dibayar(): void
    {
        $produk = $this->produk(4);
        $pesanan = $this->pesanan($produk);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
                'gross_amount' => number_format($pesanan->total, 2, '.', ''),
                'status_code' => '200',
            ]),
        ]);

        $this->get(route('toko.selesai', $pesanan))
            ->assertRedirect(route('toko.pesanan', $pesanan));

        $this->assertSame(StatusPembayaran::DIBAYAR, $pesanan->fresh()->status);
        $this->assertSame(3, $produk->fresh()->stok);
    }
}
