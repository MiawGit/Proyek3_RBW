<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->decimal('persen_diskon', 5, 2)->default(0);
            $table->unsignedInteger('harga_paket')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('paket_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->string('peran', 20)->default('stok_baru'); // stok_baru | stok_lama
            $table->timestamps();

            $table->unique(['paket_id', 'produk_id']);
        });

        Schema::table('pesanan_item', function (Blueprint $table) {
            $table->foreignId('paket_id')->nullable()->after('produk_id')->constrained('paket')->nullOnDelete();
            $table->string('nama_paket', 150)->nullable()->after('nama_produk');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_item', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paket_id');
            $table->dropColumn('nama_paket');
        });

        Schema::dropIfExists('paket_item');
        Schema::dropIfExists('paket');
    }
};
