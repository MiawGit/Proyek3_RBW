<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Produk;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_utama_diarahkan_ke_katalog(): void
    {
        $this->get('/')->assertRedirect(route('produk.index'));
    }

    public function test_katalog_menampilkan_produk_dan_paket(): void
    {
        $this->get('/produk')
            ->assertOk()
            ->assertSee('Rumah Batik Wijaya')
            ->assertSee(Produk::firstOrFail()->nama_lengkap);

        $paket = Paket::with('items')->firstOrFail();

        $this->get('/produk')->assertSee($paket->nama);
        $this->get('/paket')->assertOk()->assertSee($paket->nama);
    }

    public function test_filter_katalog_berdasarkan_kategori_dan_seri(): void
    {
        $semua = Produk::count();
        $this->assertSame($semua, $this->get('/produk')->viewData('produk')->total());

        $this->get('/produk?jenis=1')->assertOk();
        $this->get('/produk?seri=1')->assertOk();
        $this->get('/produk?q=tidak-ada-produk')->assertOk();
    }

    public function test_detail_produk_tampil(): void
    {
        $produk = Produk::firstOrFail();

        $this->get('/produk/'.$produk->slug)
            ->assertOk()
            ->assertSee($produk->nama_lengkap);
    }
}
