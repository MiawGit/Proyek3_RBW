<?php

namespace Tests\Feature;

use App\Models\Jenis;
use App\Models\Produk;
use App\Models\Seri;
use App\Models\StatusKesiapan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@rbw.test')->firstOrFail();
    }

    private function buyer(): User
    {
        return User::where('email', 'user@rbw.test')->firstOrFail();
    }

    public function test_admin_can_view_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_user_cannot_view_dashboard(): void
    {
        $this->actingAs($this->buyer())->get('/admin')->assertForbidden();
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $this->post('/login', [
            'email' => 'admin@rbw.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_user_login_redirects_to_home(): void
    {
        $this->post('/login', [
            'email' => 'user@rbw.test',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($this->buyer());
    }

    public function test_admin_can_view_laporan_penjualan(): void
    {
        $this->actingAs($this->admin())->get('/admin/laporan')->assertOk()->assertSee('Laporan Penjualan');
    }

    public function test_admin_can_view_produk_list(): void
    {
        $this->actingAs($this->admin())->get('/admin/produk')->assertOk()->assertSee('Manajemen Produk');
    }

    public function test_admin_can_view_produk_create_form(): void
    {
        $this->actingAs($this->admin())->get('/admin/produk/create')->assertOk()->assertSee('Tambah Produk');
    }

    public function test_admin_can_view_produk_edit_form(): void
    {
        $produk = Produk::orderBy('id')->firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('admin.produk.edit', $produk))
            ->assertOk()
            ->assertSee('Edit Produk');
    }

    public function test_admin_can_view_pengguna_list(): void
    {
        $this->actingAs($this->admin())->get('/admin/pengguna')->assertOk()->assertSee('Kelola Pengguna');
    }

    public function test_admin_can_create_produk(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', [
            'nama_lengkap' => 'Batik Test Baru',
            'nama_model' => 'Model Test',
            'jenis_id' => Jenis::first()->id,
            'seri_id' => Seri::first()->id,
            'harga' => 250000,
            'stok' => 7,
            'status_kesiapan_id' => StatusKesiapan::first()->id,
        ])->assertRedirect(route('admin.produk.index'));

        $this->assertDatabaseHas('produk', [
            'nama_lengkap' => 'Batik Test Baru',
            'stok' => 7,
        ]);
    }

    public function test_admin_can_change_user_role(): void
    {
        $target = $this->buyer();

        $this->actingAs($this->admin())
            ->patch('/admin/pengguna/'.$target->id.'/role', ['role' => 'admin'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'admin']);
    }
}
