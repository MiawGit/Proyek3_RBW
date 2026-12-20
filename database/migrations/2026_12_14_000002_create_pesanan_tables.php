<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pesanan', 30)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('status_pesanan_id')->constrained('ref_status_pesanan');

            $table->string('nama_penerima', 120);
            $table->string('no_telepon', 30);
            $table->text('alamat');
            $table->string('kota', 80);
            $table->string('kode_pos', 15);
            $table->text('catatan')->nullable();

            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('jumlah_item_paket')->default(0);
            $table->decimal('persen_diskon', 5, 2)->default(0);
            $table->unsignedInteger('nominal_diskon')->default(0);
            $table->unsignedInteger('total');

            $table->string('metode_pembayaran', 60)->nullable();
            $table->string('nomor_resi', 80)->nullable();
            $table->timestamp('batas_bayar_at')->nullable();
            $table->timestamp('dibayar_at')->nullable();
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pesanan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk');
            $table->string('nama_produk', 200);
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('qty');
            $table->boolean('is_paket_sale')->default(false);
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_item');
        Schema::dropIfExists('pesanan');
    }
};
