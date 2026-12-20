<?php

namespace Tests\Feature;

use App\Models\Produk;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_paket_sale_tampil_di_atas_katalog_dan_tidak_dobel(): void
    {
        Produk::whereKey(10)->update(['jenis_stok' => Produk::STOK_LAMA]);

        $halaman = $this->get('/produk')->assertOk()->assertSee('Lihat semua paket sale');

        $this->assertSame([10], $halaman->viewData('produkSale')->pluck('id')->all());
        $this->assertSame(71, $halaman->viewData('produk')->total());
        $this->assertSame(1, $this->get('/paket-sale')->viewData('produk')->total());
    }

    public function test_produk_populer_tidak_masuk_paket(): void
    {
        Produk::whereKey(1)->update(['jenis_stok' => Produk::STOK_LAMA, 'populer' => true]);

        $this->assertSame(0, $this->get('/paket-sale')->viewData('produk')->total());
        $this->assertSame(72, $this->get('/produk')->viewData('produk')->total());
    }

    public function test_hanya_siap_jual_bila_diaktifkan(): void
    {
        config(['mitra.hanya_siap_jual' => true]);
        Produk::whereKey(1)->update(['stok' => 2, 'status_kesiapan_id' => 4]);

        $this->assertSame(1, $this->get('/produk')->viewData('produk')->total());
        $this->get('/produk/'.Produk::find(2)->slug)->assertNotFound();
    }

    public function test_filter_nama_seri_harga_dan_parameter_aneh(): void
    {
        $this->assertSame(12, $this->get('/produk?seri=lawasan-blue')->viewData('produk')->total());
        $this->assertSame(0, $this->get('/produk?seri=tidak-ada')->viewData('produk')->total());
        $this->assertSame(0, $this->get('/produk?min=99999999')->viewData('produk')->total());
        $this->get('/produk?seri[]=1&q[]=a&urut[]=x&min=abc')->assertOk();
        $this->get('/')->assertRedirect(route('produk.index'));
    }

    public function test_unduh_gambar_menyimpan_foto_galeri(): void
    {
        $this->app->usePublicPath(sys_get_temp_dir().'/rbw-'.uniqid());
        Produk::where('slug', '!=', 'blue-arumi-blouse')->update(['url_sumber' => null]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        Http::fake([
            '*/product/*' => Http::response('<div class="woocommerce-product-gallery__image"><a href="https://contoh.test/Foto-–-1.png">x</a></div>'),
            'contoh.test/*' => Http::response($png),
        ]);

        $this->artisan('produk:unduh-gambar')->assertSuccessful();

        $this->assertFileExists(public_path('images/produk/blue-arumi-blouse.png'));
    }
}
