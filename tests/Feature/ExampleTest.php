<?php

namespace Tests\Feature;

use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('Katalog Seri');
    }

    public function test_catalog_page_lists_products(): void
    {
        $this->get('/produk')->assertOk()->assertSee('Attyra');
    }

    public function test_product_detail_loads(): void
    {
        $produk = Produk::orderBy('id')->first();

        $this->get('/produk/'.$produk->slug)
            ->assertOk()
            ->assertSee($produk->nama_model);
    }
}
