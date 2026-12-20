<?php

use App\Http\Controllers\MidtransNotifikasiController;
use App\Http\Controllers\TokoController;
use Illuminate\Support\Facades\Route;

Route::get('/toko', [TokoController::class, 'index'])->name('toko.index');
Route::get('/toko/{produk}/beli', [TokoController::class, 'form'])->name('toko.form');
Route::post('/toko/{produk}/beli', [TokoController::class, 'bayar'])
    ->middleware('throttle:10,1')->name('toko.bayar');
Route::get('/pesanan/{pesanan}', [TokoController::class, 'pesanan'])->name('toko.pesanan');
Route::post('/pesanan/{pesanan}/bayar-ulang', [TokoController::class, 'bayarUlang'])
    ->middleware('throttle:10,1')->name('toko.bayar-ulang');
Route::get('/pesanan/{pesanan}/selesai', [TokoController::class, 'selesai'])->name('toko.selesai');

Route::post('/midtrans/notifikasi', MidtransNotifikasiController::class)->name('midtrans.notifikasi');
