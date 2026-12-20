<?php

namespace Tests\Feature;

use App\Models\Jenis;
use App\Models\Paket;
use App\Models\PaketItem;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Models\Seri;
use App\Models\StatusPesanan;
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

    private function pelanggan(): User
    {
        return User::where('email', 'user@rbw.test')->firstOrFail();
    }

    /* ---------- Role & login ---------- */

    public function test_admin_login_diarahkan_ke_dashboard_admin(): void
    {
        $this->post('/login', [
            'email' => 'admin@rbw.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.index'));

        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_customer_login_diarahkan_ke_katalog(): void
    {
        $this->post('/login', [
            'email' => 'user@rbw.test',
            'password' => 'password',
        ])->assertRedirect(route('produk.index'));

        $this->assertAuthenticatedAs($this->pelanggan());
    }

    public function test_admin_bisa_membuka_dashboard(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Ringkasan Toko');
    }

    public function test_customer_tidak_bisa_membuka_halaman_admin(): void
    {
        foreach (['admin.index', 'admin.produk', 'admin.paket', 'admin.pesanan', 'admin.akun', 'admin.laporan'] as $rute) {
            $this->actingAs($this->pelanggan())->get(route($rute))->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.index'))->assertRedirect(route('login'));
    }

    public function test_registrasi_publik_selalu_role_user(): void
    {
        $this->post('/register', [
            'name' => 'Pembeli Baru',
            'email' => 'baru@rbw.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('users', ['email' => 'baru@rbw.test', 'role' => User::USER]);
        $this->actingAs(User::where('email', 'baru@rbw.test')->first())
            ->get(route('admin.index'))
            ->assertForbidden();
    }

    /* ---------- Produk, kategori, stok ---------- */

    public function test_admin_bisa_menambah_produk_dan_masuk_ke_paket(): void
    {
        $paket = Paket::with('items')->firstOrFail();
        $jumlahAwal = $paket->items->count();

        $this->actingAs($this->admin())->post(route('admin.produk.store'), [
            'nama_lengkap' => 'Kebaya Uji Coba',
            'nama_model' => 'Uji',
            'seri_id' => Seri::firstOrFail()->id,
            'jenis_id' => Jenis::firstOrFail()->id,
            'harga' => 250000,
            'stok' => 4,
            'jenis_stok' => 'Reguler',
            'status_kesiapan_id' => 4,
            'paket_id' => $paket->id,
            'paket_qty' => 2,
            'paket_peran' => PaketItem::PERAN_STOK_BARU,
        ])->assertRedirect(route('admin.produk'));

        $produk = Produk::where('nama_lengkap', 'Kebaya Uji Coba')->firstOrFail();
        $this->assertSame('kebaya-uji-coba', $produk->slug);
        $this->assertDatabaseHas('paket_item', [
            'paket_id' => $paket->id,
            'produk_id' => $produk->id,
            'qty' => 2,
        ]);
        $this->assertSame($jumlahAwal + 1, $paket->fresh()->items->count());
    }

    public function test_admin_bisa_ubah_stok_dan_harga_lewat_tabel_produk(): void
    {
        $produk = Produk::firstOrFail();

        $this->actingAs($this->admin())->patch(route('admin.produk.update', $produk), [
            'harga' => 123456,
            'stok' => 9,
            'status_kesiapan_id' => 4,
            'jenis_stok' => 'Stok Lama',
            'populer' => 1,
        ])->assertRedirect();

        $produk->refresh();
        $this->assertSame(123456, $produk->harga);
        $this->assertSame(9, $produk->stok);
        $this->assertSame('Stok Lama', $produk->jenis_stok);
        $this->assertTrue($produk->populer);
    }

    public function test_admin_bisa_menambah_kategori_dan_koleksi(): void
    {
        $this->actingAs($this->admin())->post(route('admin.jenis.store'), ['nama' => 'Kebaya'])
            ->assertRedirect();
        $this->assertDatabaseHas('ref_jenis', ['nama' => 'Kebaya']);

        $this->actingAs($this->admin())->post(route('admin.seri.store'), ['nama' => 'Parang'])
            ->assertRedirect();
        $this->assertDatabaseHas('ref_seri', ['nama' => 'Parang']);
    }

    /* ---------- Paket ---------- */

    public function test_admin_bisa_membuat_paket_dan_menambah_produk(): void
    {
        $produk = Produk::firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.paket.store'), [
            'nama' => 'Paket Uji',
            'deskripsi' => 'Paket pengujian',
            'persen_diskon' => 10,
            'aktif' => 1,
        ])->assertRedirect();

        $paket = Paket::where('nama', 'Paket Uji')->firstOrFail();

        $this->actingAs($this->admin())->post(route('admin.paket.item.store', $paket), [
            'produk_id' => $produk->id,
            'qty' => 1,
            'peran' => PaketItem::PERAN_STOK_BARU,
        ])->assertRedirect();

        $this->assertDatabaseHas('paket_item', ['paket_id' => $paket->id, 'produk_id' => $produk->id]);
    }

    /* ---------- Pesanan masuk & laporan ---------- */

    public function test_halaman_pesanan_menampilkan_daftar_pembelian(): void
    {
        $pesanan = Pesanan::with('user')->whereIn('status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)->latest('id')->firstOrFail();

        $this->actingAs($this->admin())
            ->get(route('admin.pesanan'))
            ->assertOk()
            ->assertSee($pesanan->nomor_pesanan)
            ->assertSee($pesanan->user->name);

        $this->actingAs($this->admin())
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Data Pembeli')
            ->assertSee('Status Pembayaran');
    }

    public function test_admin_bisa_memproses_dan_mengirim_pesanan(): void
    {
        $pesanan = Pesanan::where('status_pesanan_id', StatusPesanan::LUNAS)->firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.pesanan.proses', $pesanan))
            ->assertRedirect();
        $this->assertSame(StatusPesanan::DIPROSES, $pesanan->fresh()->status_pesanan_id);

        $this->actingAs($this->admin())
            ->post(route('admin.pesanan.kirim', $pesanan), ['nomor_resi' => 'JNE-001'])
            ->assertRedirect();
        $pesanan->refresh();
        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->status_pesanan_id);
        $this->assertSame('JNE-001', $pesanan->nomor_resi);
    }

    public function test_laporan_menghitung_kuantitas_dan_pemasukan_per_produk(): void
    {
        $dari = now()->subDays(60)->format('Y-m-d');
        $sampai = now()->format('Y-m-d');

        $harapan = PesananItem::query()
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_item.pesanan_id')
            ->whereIn('pesanan.status_pesanan_id', StatusPesanan::STATUS_TERBAYAR)
            ->whereBetween('pesanan.created_at', [$dari.' 00:00:00', $sampai.' 23:59:59'])
            ->groupBy('produk_id')
            ->orderByRaw('SUM(pesanan_item.qty) DESC')
            ->selectRaw('produk_id, SUM(pesanan_item.qty) as qty, SUM(pesanan_item.subtotal) as omzet')
            ->get();

        $this->assertNotEmpty($harapan);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan', ['dari' => $dari, 'sampai' => $sampai]))
            ->assertOk()
            ->assertSee('Produk Terjual per Periode')
            ->assertSee(Produk::find($harapan->first()->produk_id)->nama_lengkap)
            ->assertSee(number_format((int) $harapan->first()->qty, 0, ',', '.').' pcs');

        $this->actingAs($this->admin())
            ->get(route('admin.laporan', ['dari' => $dari, 'sampai' => $sampai, 'export' => 'csv']))
            ->assertOk()
            ->assertDownload();
    }

    /* ---------- Akun ---------- */

    public function test_admin_bisa_membuat_akun_customer_dan_mengubah_role(): void
    {
        $this->actingAs($this->admin())->post(route('admin.akun.store'), [
            'name' => 'Akun Uji',
            'email' => 'uji@rbw.test',
            'password' => 'password123',
            'role' => User::USER,
        ])->assertRedirect();

        $akun = User::where('email', 'uji@rbw.test')->firstOrFail();
        $this->assertSame(User::USER, $akun->role);

        $this->actingAs($this->admin())
            ->patch(route('admin.akun.role', $akun), ['role' => User::ADMIN])
            ->assertRedirect();
        $this->assertSame(User::ADMIN, $akun->fresh()->role);
    }

    public function test_admin_tidak_bisa_menurunkan_role_sendiri(): void
    {
        $this->actingAs($this->admin())
            ->patch(route('admin.akun.role', $this->admin()), ['role' => User::USER])
            ->assertRedirect();

        $this->assertSame(User::ADMIN, $this->admin()->fresh()->role);
    }

    public function test_semua_halaman_admin_dapat_dirender(): void
    {
        $admin = $this->admin();
        $produk = Produk::firstOrFail();

        $halaman = [
            route('admin.index') => 'Ringkasan Toko',
            route('admin.produk') => 'Produk',
            route('admin.produk.create') => 'Tambah Produk',
            route('admin.produk.edit', $produk) => 'Ubah Produk',
            route('admin.kategori') => 'Kategori',
            route('admin.paket') => 'Paket',
            route('admin.pesanan') => 'Pesanan Masuk',
            route('admin.pesanan', ['status' => StatusPesanan::LUNAS, 'q' => 'INV']) => 'Pesanan Masuk',
            route('admin.akun') => 'Akun',
            route('admin.laporan') => 'Laporan Penjualan',
        ];

        foreach ($halaman as $url => $teks) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee($teks);
        }
    }
}
