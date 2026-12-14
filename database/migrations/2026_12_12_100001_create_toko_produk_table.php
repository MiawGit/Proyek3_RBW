<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toko_produk', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('nama');
            $t->string('jenis')->nullable();
            $t->string('seri')->nullable();
            $t->unsignedBigInteger('harga');
            $t->unsignedInteger('berat_g')->nullable();
            $t->string('ukuran')->nullable();
            $t->integer('stok')->nullable();
            $t->text('gambar')->nullable();
            $t->text('url_sumber')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toko_produk');
    }
};
