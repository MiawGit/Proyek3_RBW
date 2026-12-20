<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusPesanan;
use App\Models\User;
use App\Services\KeranjangService;
use Database\Seeders\RefSeeder;
use Database\Seeders\StokProdukSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\ProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Data master + stok tanpa pesanan demo agar perhitungan transaksi bersih.
        $this->seed([
            RefSeeder::class,
            ProdukSeeder::class,
            StokProdukSeeder::class,
            UserSeeder::class,
        ]);
    }

    private function customer(): User
    {
        return User::where('email', 'user@rbw.test')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@rbw.test')->firstOrFail();
    }

    public function test_keranjang_menambah_produk_dan_validasi_stok(): void
    {
        $produk = Produk::firstOrFail();
        $produk->update(['stok' => 2, 'status_kesiapan_id' => 4]);

        $this->postJson(route('keranjang.tambah', $produk), ['qty' => 1])
            ->assertOk()
            ->assertJsonPath('keranjang.total_qty', 1);

        // BR-02: qty melebihi stok ditolak.
        $this->patchJson(route('keranjang.ubah', $produk), ['qty' => 5])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }

    public function test_checkout_mengunci_stok_dan_batalkan_mengembalikan_stok(): void
    {
        $customer = $this->customer();
        $produk = Produk::firstOrFail();
        $produk->update(['stok' => 5, 'harga' => 500000, 'status_kesiapan_id' => 4]);

        $this->actingAs($customer)->post(route('keranjang.tambah', $produk), ['qty' => 2]);

        $this->actingAs($customer)->post(route('checkout'), [
            'nama_penerima' => 'Rina Pelanggan',
            'no_telepon' => '08123456789',
            'alamat' => 'Jl. Merdeka 1',
            'kota' => 'Bandung',
            'kode_pos' => '40111',
        ])->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->status_pesanan_id);
        $this->assertSame(1000000, $pesanan->total);
        $this->assertSame(3, $produk->fresh()->stok);
        $this->assertSame(0, app(KeranjangService::class)->ringkasan()['total_qty']);

        // Batalkan sebelum bayar -> stok kembali ke 5 (BR-10).
        $this->actingAs($customer)
            ->post(route('pesanan.batalkan', $pesanan))
            ->assertRedirect(route('pesanan.index'));

        $this->assertSame(StatusPesanan::DIBATALKAN, $pesanan->fresh()->status_pesanan_id);
        $this->assertSame(5, $produk->fresh()->stok);
    }

    public function test_alur_bayar_proses_kirim_terima_dan_otorisasi_role(): void
    {
        $customer = $this->customer();
        $admin = $this->admin();

        $produk = Produk::firstOrFail();
        $produk->update(['stok' => 4, 'harga' => 300000, 'status_kesiapan_id' => 4]);

        $this->actingAs($customer)->post(route('keranjang.tambah', $produk), ['qty' => 1]);
        $this->actingAs($customer)->post(route('checkout'), [
            'nama_penerima' => 'Rina',
            'no_telepon' => '0811111111',
            'alamat' => 'Jl. Asia Afrika',
            'kota' => 'Bandung',
            'kode_pos' => '40112',
        ]);
        $pesanan = Pesanan::firstOrFail();

        // Customer tidak boleh membuka area admin.
        $this->actingAs($customer)->get(route('admin.index'))->assertForbidden();

        // Belum Lunas: admin belum bisa memproses pesanan.
        $this->actingAs($admin)->post(route('admin.pesanan.proses', $pesanan));
        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan_id);

        // Customer konfirmasi bayar -> Lunas.
        $this->actingAs($customer)->post(route('pesanan.konfirmasi', $pesanan), [
            'metode_pembayaran' => 'QRIS / E-Wallet',
        ]);
        $this->assertSame(StatusPesanan::LUNAS, $pesanan->fresh()->status_pesanan_id);

        // Admin proses -> kirim.
        $this->actingAs($admin)->post(route('admin.pesanan.proses', $pesanan));
        $this->assertSame(StatusPesanan::DIPROSES, $pesanan->fresh()->status_pesanan_id);

        $this->actingAs($admin)->post(route('admin.pesanan.kirim', $pesanan), ['nomor_resi' => 'RESI-999']);
        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->fresh()->status_pesanan_id);

        // Customer terima -> Selesai.
        $this->actingAs($customer)->post(route('pesanan.terima', $pesanan));
        $this->assertSame(StatusPesanan::SELESAI, $pesanan->fresh()->status_pesanan_id);
    }

    public function test_customer_bisa_menambah_paket_ke_keranjang(): void
    {
        $this->seed(\Database\Seeders\PaketSeeder::class);
        $paket = Paket::with('items.produk')->firstOrFail();

        // Pastikan semua komponen paket punya stok cukup.
        foreach ($paket->items as $item) {
            $item->produk->update(['stok' => 10, 'status_kesiapan_id' => 4]);
        }

        $this->actingAs($this->customer())
            ->post(route('keranjang.paket.tambah', $paket), ['qty' => 1])
            ->assertRedirect();

        $this->assertSame(1, app(KeranjangService::class)->ringkasan()['jumlah_item_paket']);
    }
}
