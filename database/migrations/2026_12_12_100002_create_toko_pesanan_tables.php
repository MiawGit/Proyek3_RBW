<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toko_pesanan', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 50)->unique();
            $t->string('nama_pembeli');
            $t->string('email');
            $t->string('telepon', 20);
            $t->unsignedBigInteger('total');
            $t->string('status', 20)->default('menunggu');
            $t->string('metode_bayar')->nullable();
            $t->string('snap_token')->nullable();
            $t->timestamp('dibayar_pada')->nullable();
            $t->timestamps();
        });

        Schema::create('toko_pesanan_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->constrained('toko_pesanan')->cascadeOnDelete();
            $t->foreignId('produk_id')->constrained('toko_produk');
            $t->string('nama');
            $t->unsignedBigInteger('harga');
            $t->unsignedInteger('jumlah');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toko_pesanan_item');
        Schema::dropIfExists('toko_pesanan');
    }
};
