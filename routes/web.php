<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [KatalogController::class, 'index'])->name('produk.index');
Route::get('/produk/{produk}', [KatalogController::class, 'show'])->name('produk.show');

// Area admin: hanya bisa diakses oleh pengguna dengan role admin.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [DashboardController::class, 'laporan'])->name('laporan');
    Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
    Route::patch('/pengguna/{user}/role', [UserController::class, 'updateRole'])->name('pengguna.role');
    Route::resource('produk', ProdukController::class)->except(['show']);
});
