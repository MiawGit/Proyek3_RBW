<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusPesanan;
use App\Models\TierDiskon;
use App\Models\User;
use App\Services\KeranjangService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_keranjang_menghitung_diskon_hanya_untuk_paket_sale_dan_validasi_stok(): void
    {
        $reguler = Produk::findOrFail(1);
        $reguler->update(['harga' => 1000000, 'stok' => 5, 'status_kesiapan_id' => 4]);

        $sale1 = Produk::findOrFail(2);
        $sale1->update(['harga' => 500000, 'jenis_stok' => Produk::STOK_LAMA, 'stok' => 2, 'status_kesiapan_id' => 4]);

        $sale2 = Produk::findOrFail(3);
        $sale2->update(['harga' => 400000, 'jenis_stok' => Produk::STOK_LAMA, 'stok' => 3, 'status_kesiapan_id' => 4]);

        // Tambah 1 reguler + 2 paket sale => 2 item paket mendapat diskon 10% hanya pada item paket (900.000 * 10% = 90.000).
        $this->postJson(route('keranjang.tambah', $reguler), ['qty' => 1])->assertOk();
        $this->postJson(route('keranjang.tambah', $sale1), ['qty' => 1])->assertOk();
        $res = $this->postJson(route('keranjang.tambah', $sale2), ['qty' => 1])->assertOk();

        $res->assertJsonPath('keranjang.total_qty', 3)
            ->assertJsonPath('keranjang.jumlah_item_paket', 2)
            ->assertJsonPath('keranjang.persen_diskon', 10)
            ->assertJsonPath('keranjang.nominal_diskon', 90000)
            ->assertJsonPath('keranjang.total', 1810000);

        // BR-02: melebihi stok ditolak (sale1 stok 2, coba set qty 3).
        $this->patchJson(route('keranjang.ubah', $sale1), ['qty' => 3])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }

    public function test_checkout_mengunci_stok_bayar_dan_batalkan(): void
    {
        $customer = User::where('email', 'customer@rbw.test')->firstOrFail();
        $sale1 = Produk::findOrFail(10);
        $sale1->update(['harga' => 500000, 'jenis_stok' => Produk::STOK_LAMA, 'stok' => 5, 'status_kesiapan_id' => 4]);

        $this->post(route('keranjang.tambah', $sale1), ['qty' => 2]);

        // Tamu diarahkan ke login jika mencoba checkout.
        $this->post(route('checkout'), [
            'nama_penerima' => 'Rina',
            'no_telepon' => '08123456789',
            'alamat' => 'Jl. Merdeka 1',
            'kota' => 'Bandung',
            'kode_pos' => '40111',
        ])->assertRedirect(route('login'));

        // Customer checkout -> stok berkurang dari 5 jadi 3.
        $this->actingAs($customer)
            ->post(route('checkout'), [
                'nama_penerima' => 'Rina Pelanggan',
                'no_telepon' => '08123456789',
                'alamat' => 'Jl. Merdeka 1',
                'kota' => 'Bandung',
                'kode_pos' => '40111',
            ])
            ->assertRedirect();

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->status_pesanan_id);
        $this->assertSame(100000, $pesanan->nominal_diskon);
        $this->assertSame(900000, $pesanan->total);
        $this->assertSame(3, $sale1->fresh()->stok);
        $this->assertSame(0, app(KeranjangService::class)->ringkasan()['total_qty']);

        // Batalkan sebelum bayar -> stok kembali ke 5 (BR-10).
        $this->actingAs($customer)
            ->post(route('pesanan.batalkan', $pesanan))
            ->assertRedirect(route('pesanan.index'));

        $this->assertSame(StatusPesanan::DIBATALKAN, $pesanan->fresh()->status_pesanan_id);
        $this->assertSame(5, $sale1->fresh()->stok);
    }

    public function test_alur_pembayaran_dan_pengiriman_staff_serta_otorisasi_role(): void
    {
        $customer = User::where('email', 'customer@rbw.test')->firstOrFail();
        $staff = User::where('email', 'staff@rbw.test')->firstOrFail();
        $admin = User::where('email', 'admin@rbw.test')->firstOrFail();

        $produk = Produk::findOrFail(5);
        $produk->update(['stok' => 4, 'status_kesiapan_id' => 4]);

        $this->actingAs($customer)->post(route('keranjang.tambah', $produk), ['qty' => 1]);
        $this->actingAs($customer)->post(route('checkout'), [
            'nama_penerima' => 'Rina',
            'no_telepon' => '0811111111',
            'alamat' => 'Jl. Asia Afrika',
            'kota' => 'Bandung',
            'kode_pos' => '40112',
        ]);
        $pesanan = Pesanan::firstOrFail();

        // BR-11 & BR-12: customer/staff tidak bisa masuk halaman terlarang.
        $this->actingAs($customer)->get(route('staff.pesanan'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.index'))->assertForbidden();

        // BR-09: staff tidak bisa proses sebelum Lunas.
        $this->actingAs($staff)->post(route('staff.pesanan.proses', $pesanan));
        $this->assertSame(StatusPesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status_pesanan_id);

        // Customer konfirmasi bayar -> Lunas.
        $this->actingAs($customer)->post(route('pesanan.konfirmasi', $pesanan), [
            'metode_pembayaran' => 'QRIS / E-Wallet',
        ]);
        $this->assertSame(StatusPesanan::LUNAS, $pesanan->fresh()->status_pesanan_id);

        // BR-10: customer tidak bisa batalkan setelah Lunas.
        $this->actingAs($customer)->post(route('pesanan.batalkan', $pesanan));
        $this->assertSame(StatusPesanan::LUNAS, $pesanan->fresh()->status_pesanan_id);

        // Staff proses -> kirim -> customer terima.
        $this->actingAs($staff)->post(route('staff.pesanan.proses', $pesanan));
        $this->assertSame(StatusPesanan::DIPROSES, $pesanan->fresh()->status_pesanan_id);

        $this->actingAs($staff)->post(route('staff.pesanan.kirim', $pesanan), ['nomor_resi' => 'RESI-999']);
        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->fresh()->status_pesanan_id);

        $this->actingAs($customer)->post(route('pesanan.terima', $pesanan));
        $this->assertSame(StatusPesanan::SELESAI, $pesanan->fresh()->status_pesanan_id);

        // BR-04: admin tidak boleh memasukkan produk populer ke Paket Sale.
        $pop = Produk::findOrFail(1);
        $pop->update(['populer' => true]);
        $this->actingAs($admin)->post(route('admin.paket.produk.add'), ['produk_id' => $pop->id]);
        $this->assertNotSame(Produk::STOK_LAMA, $pop->fresh()->jenis_stok);

        // Admin bisa tambah tier diskon & buat akun staff (BR-13).
        $this->actingAs($admin)->post(route('admin.paket.tier.store'), ['min_item' => 5, 'persen_diskon' => 25]);
        $this->assertTrue(TierDiskon::where('min_item', 5)->exists());

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Staff Baru',
            'email' => 'baru@rbw.test',
            'password' => 'password123',
        ]);
        $this->assertSame(User::STAFF, User::where('email', 'baru@rbw.test')->firstOrFail()->role);
    }
}
