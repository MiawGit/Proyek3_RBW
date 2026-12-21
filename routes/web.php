<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MidtransNotifikasiController;
use App\Http\Controllers\OperasionalController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/checkout', [PesananController::class, 'checkout'])->name('checkout');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/bayar/{pesanan}', [PesananController::class, 'bayar'])->name('pesanan.bayar');
    Route::post('/bayar/{pesanan}/konfirmasi', [PesananController::class, 'konfirmasiBayar'])->name('pesanan.konfirmasi');
    Route::post('/bayar/{pesanan}/snap', [PesananController::class, 'buatUlangPembayaran'])
        ->middleware('throttle:10,1')->name('pesanan.snap');
    Route::get('/bayar/{pesanan}/selesai', [PesananController::class, 'selesaiBayar'])->name('pesanan.selesai');
    Route::post('/bayar/{pesanan}/kedaluwarsa', [PesananController::class, 'kedaluwarsa'])->name('pesanan.kedaluwarsa');
    Route::post('/pesanan/{pesanan}/batalkan', [PesananController::class, 'batalkan'])->name('pesanan.batalkan');
    Route::post('/pesanan/{pesanan}/terima', [PesananController::class, 'terima'])->name('pesanan.terima');
});

// Dashboard admin: hanya dapat diakses akun dengan role admin.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [OperasionalController::class, 'ringkasan'])->name('index');

    // Produk & stok
    Route::get('/produk', [OperasionalController::class, 'produkIndex'])->name('produk');
    Route::get('/produk/baru', [OperasionalController::class, 'produkCreate'])->name('produk.create');
    Route::post('/produk', [OperasionalController::class, 'produkStore'])->name('produk.store');
    Route::get('/produk/{produk}/ubah', [OperasionalController::class, 'produkEdit'])->name('produk.edit');
    Route::patch('/produk/{produk}', [OperasionalController::class, 'updateProduk'])->name('produk.update');
    Route::delete('/produk/{produk}', [OperasionalController::class, 'produkDestroy'])->name('produk.destroy');

    // Kategori (jenis) & koleksi (seri)
    Route::get('/kategori', [OperasionalController::class, 'kategoriIndex'])->name('kategori');
    Route::post('/kategori/jenis', [OperasionalController::class, 'jenisStore'])->name('jenis.store');
    Route::delete('/kategori/jenis/{jenis}', [OperasionalController::class, 'jenisDestroy'])->name('jenis.destroy');
    Route::post('/kategori/seri', [OperasionalController::class, 'seriStore'])->name('seri.store');
    Route::delete('/kategori/seri/{seri}', [OperasionalController::class, 'seriDestroy'])->name('seri.destroy');

    // Paket & diskon
    Route::get('/paket', [OperasionalController::class, 'paketIndex'])->name('paket');
    Route::post('/paket', [OperasionalController::class, 'storePaket'])->name('paket.store');
    Route::patch('/paket/{paket}', [OperasionalController::class, 'updatePaket'])->name('paket.update');
    Route::delete('/paket/{paket}', [OperasionalController::class, 'destroyPaket'])->name('paket.destroy');
    Route::post('/paket/{paket}/item', [OperasionalController::class, 'tambahItemPaket'])->name('paket.item.store');
    Route::delete('/paket/{paket}/item/{item}', [OperasionalController::class, 'hapusItemPaket'])->name('paket.item.destroy');

    // Pesanan masuk / daftar pembelian
    Route::get('/pesanan', [OperasionalController::class, 'pesananIndex'])->name('pesanan');
    Route::get('/pesanan/{pesanan}', [OperasionalController::class, 'pesananShow'])->name('pesanan.show');
    Route::post('/pesanan/{pesanan}/proses', [OperasionalController::class, 'prosesPesanan'])->name('pesanan.proses');
    Route::post('/pesanan/{pesanan}/kirim', [OperasionalController::class, 'kirimPesanan'])->name('pesanan.kirim');

    // Akun pengguna (customer & admin)
    Route::get('/akun', [OperasionalController::class, 'akunIndex'])->name('akun');
    Route::post('/akun', [OperasionalController::class, 'buatAkun'])->name('akun.store');
    Route::patch('/akun/{user}/role', [OperasionalController::class, 'updateRoleAkun'])->name('akun.role');
    Route::delete('/akun/{user}', [OperasionalController::class, 'hapusAkun'])->name('akun.destroy');

    // Laporan penjualan
    Route::get('/laporan', [OperasionalController::class, 'laporanIndex'])->name('laporan');
});

Route::get('/', fn () => redirect()->route('produk.index'));
Route::get('/produk', [KatalogController::class, 'index'])->name('produk.index');
Route::get('/produk/{produk}', [KatalogController::class, 'show'])->name('produk.show');
Route::get('/paket', [KatalogController::class, 'paket'])->name('paket.index');

Route::prefix('keranjang')->name('keranjang.')->group(function () {
    Route::get('/', [KeranjangController::class, 'index'])->name('index');
    Route::post('/tambah/{produk}', [KeranjangController::class, 'tambah'])->name('tambah');
    Route::patch('/ubah/{produk}', [KeranjangController::class, 'ubah'])->name('ubah');
    Route::delete('/hapus/{produk}', [KeranjangController::class, 'hapus'])->name('hapus');
    Route::post('/paket/tambah/{paket}', [KeranjangController::class, 'tambahPaket'])->name('paket.tambah');
    Route::patch('/paket/ubah/{paket}', [KeranjangController::class, 'ubahPaket'])->name('paket.ubah');
    Route::delete('/paket/hapus/{paket}', [KeranjangController::class, 'hapusPaket'])->name('paket.hapus');
    Route::delete('/kosongkan', [KeranjangController::class, 'kosongkan'])->name('kosongkan');
});

// Webhook notifikasi pembayaran Midtrans (tanpa CSRF, lihat bootstrap/app.php).
Route::post('/midtrans/notifikasi', MidtransNotifikasiController::class)->name('midtrans.notifikasi');
