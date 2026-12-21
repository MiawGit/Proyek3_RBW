<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusPesanan;
use App\Models\User;
use Database\Seeders\ProdukSeeder;
use Database\Seeders\RefSeeder;
use Database\Seeders\StokProdukSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RefSeeder::class,
            ProdukSeeder::class,
            StokProdukSeeder::class,
            UserSeeder::class,
        ]);

        config([
            'midtrans.server_key' => 'SB-Mid-server-tes',
            'midtrans.client_key' => 'SB-Mid-client-tes',
            'midtrans.signature_key' => 'SB-Mid-server-tes',
            'midtrans.is_production' => false,
        ]);
    }

    private function customer(): User
    {
        return User::where('email', 'user@rbw.test')->firstOrFail();
    }

    private function buatPesanan(Produk $produk, int $qty = 1, int $harga = 300000, int $diskon = 0): Pesanan
    {
        $subtotal = $harga * $qty;
        $total = $subtotal - $diskon;

        $pesanan = Pesanan::create([
            'nomor_pesanan' => 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'user_id' => $this->customer()->id,
            'status_pesanan_id' => StatusPesanan::MENUNGGU_PEMBAYARAN,
            'nama_penerima' => 'Pembeli Tes',
            'no_telepon' => '08123456789',
            'alamat' => 'Jl. Tes 1',
            'kota' => 'Bandung',
            'kode_pos' => '40111',
            'subtotal' => $subtotal,
            'jumlah_item_paket' => 0,
            'persen_diskon' => $diskon > 0 ? round(($diskon / $subtotal) * 100, 2) : 0,
            'nominal_diskon' => $diskon,
            'total' => $total,
            'batas_bayar_at' => now()->addDay(),
        ]);

        $pesanan->items()->create([
            'produk_id' => $produk->id,
            'nama_produk' => $produk->nama_lengkap,
            'harga_satuan' => $harga,
            'qty' => $qty,
            'is_paket_sale' => false,
            'subtotal' => $subtotal,
        ]);

        return $pesanan;
    }

    private function notifikasi(Pesanan $pesanan, array $ubah = []): array
    {
        $data = array_merge([
            'order_id' => $pesanan->nomor_pesanan,
            'status_code' => '200',
            'gross_amount' => number_format($pesanan->total, 2, '.', ''),
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ], $ubah);

        $data['signature_key'] = hash(
            'sha512',
            $data['order_id'].$data['status_code'].$data['gross_amount'].config('midtrans.signature_key'),
        );

        return $data;
    }

    public function test_halaman_bayar_membuat_snap_token_dan_memotong_diskon(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-tes',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-tes',
            ], 201),
        ]);

        $produk = Produk::firstOrFail();
        $pesanan = $this->buatPesanan($produk, 2, 300000, 50000); // total 550.000

        $this->actingAs($this->customer())
            ->get(route('pesanan.bayar', $pesanan))
            ->assertOk()
            ->assertSee('Bayar Sekarang');

        $pesanan->refresh();
        $this->assertSame('snap-token-tes', $pesanan->snap_token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-tes', $pesanan->snap_url);

        Http::assertSent(function ($request) use ($pesanan) {
            $data = $request->data();
            $jumlahItem = collect($data['item_details'] ?? [])->sum(fn ($i) => $i['price'] * $i['quantity']);

            return str_contains($request->url(), '/snap/v1/transactions')
                && $data['transaction_details']['order_id'] === $pesanan->nomor_pesanan
                && $data['transaction_details']['gross_amount'] === 550000
                && $jumlahItem === 550000;
        });
    }

    public function test_webhook_valid_menandai_lunas_dan_idempoten(): void
    {
        $produk = Produk::firstOrFail();
        $produk->update(['stok' => 3]); // stok sudah dipotong saat checkout
        $pesanan = $this->buatPesanan($produk, 2, 300000);

        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan))
            ->assertOk()
            ->assertJson(['message' => 'ok']);

        $pesanan->refresh();
        $this->assertSame(StatusPesanan::LUNAS, $pesanan->status_pesanan_id);
        $this->assertSame('QRIS / E-Wallet', $pesanan->metode_pembayaran);
        $this->assertNotNull($pesanan->dibayar_at);
        $this->assertSame(3, $produk->fresh()->stok);

        // Notifikasi ganda tidak mengubah apa pun.
        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan))->assertOk();
        $this->assertSame(StatusPesanan::LUNAS, $pesanan->fresh()->status_pesanan_id);
        $this->assertSame(3, $produk->fresh()->stok);
    }

    public function test_webhook_signature_salah_ditolak(): void
    {
        $produk = Produk::firstOrFail();
        $pesanan = $this->buatPesanan($produk);

        $data = $this->notifikasi($pesanan);
        $data['signature_key'] = str_repeat('0', 128);

        $this->postJson(route('midtrans.notifikasi'), $data)->assertStatus(403);
        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan_id);
    }

    public function test_webhook_nominal_tidak_cocok_ditolak(): void
    {
        $produk = Produk::firstOrFail();
        $pesanan = $this->buatPesanan($produk);

        $this->postJson(route('midtrans.notifikasi'), $this->notifikasi($pesanan, [
            'gross_amount' => '1.00',
        ]))->assertStatus(422);

        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan_id);
    }

    public function test_webhook_expire_mengembalikan_stok_sekali_saja(): void
    {
        $produk = Produk::firstOrFail();
        $produk->update(['stok' => 3]); // stok setelah dipotong 2 saat checkout
        $pesanan = $this->buatPesanan($produk, 2, 300000);

        $data = $this->notifikasi($pesanan, [
            'status_code' => '407',
            'transaction_status' => 'expire',
        ]);

        $this->postJson(route('midtrans.notifikasi'), $data)->assertOk();

        $this->assertSame(StatusPesanan::KEDALUWARSA, $pesanan->fresh()->status_pesanan_id);
        $this->assertSame(5, $produk->fresh()->stok);

        // Notifikasi expire ganda tidak menambah stok dua kali.
        $this->postJson(route('midtrans.notifikasi'), $data)->assertOk();
        $this->assertSame(5, $produk->fresh()->stok);
    }

    public function test_cek_status_dari_midtrans_menandai_lunas(): void
    {
        $produk = Produk::firstOrFail();
        $pesanan = $this->buatPesanan($produk, 1, 300000);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
                'gross_amount' => number_format($pesanan->total, 2, '.', ''),
                'status_code' => '200',
            ]),
        ]);

        $this->actingAs($this->customer())
            ->get(route('pesanan.selesai', $pesanan))
            ->assertRedirect(route('pesanan.bayar', $pesanan));

        $this->assertSame(StatusPesanan::LUNAS, $pesanan->fresh()->status_pesanan_id);
        $this->assertNotNull($pesanan->fresh()->dibayar_at);

        // Setelah lunas, halaman pembayaran berubah menampilkan status lunas.
        $this->actingAs($this->customer())
            ->get(route('pesanan.bayar', $pesanan))
            ->assertOk()
            ->assertSee('Pembayaran sudah diterima')
            ->assertDontSee('Bayar Sekarang');
    }
}
