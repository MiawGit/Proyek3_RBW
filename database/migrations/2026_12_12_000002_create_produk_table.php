<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('nama_lengkap', 200);
            $table->string('nama_model', 80)->nullable();

            $table->foreignId('motif_id')->nullable()->constrained('ref_motif')->nullOnDelete();
            $table->foreignId('jenis_id')->constrained('ref_jenis');
            $table->foreignId('seri_id')->constrained('ref_seri');
            $table->foreignId('bahan_utama_id')->nullable()->constrained('ref_bahan')->nullOnDelete();
            $table->foreignId('bahan_kombinasi_id')->nullable()->constrained('ref_bahan')->nullOnDelete();

            $table->string('ukuran', 12)->nullable();
            $table->unsignedInteger('harga');
            $table->unsignedInteger('harga_maks')->nullable();
            $table->unsignedInteger('berat_g')->nullable();

            $table->decimal('lingkar_badan_cm', 5, 1)->nullable();
            $table->decimal('panjang_baju_cm', 5, 1)->nullable();
            $table->decimal('lingkar_lengan_cm', 5, 1)->nullable();
            $table->decimal('lingkar_ketiak_cm', 5, 1)->nullable();
            $table->decimal('panjang_lengan_cm', 5, 1)->nullable();
            $table->decimal('panjang_samping_cm', 5, 1)->nullable();
            $table->decimal('lingkar_pinggang_cm', 5, 1)->nullable();
            $table->decimal('panjang_rok_cm', 5, 1)->nullable();
            $table->decimal('panjang_scarf_cm', 5, 1)->nullable();

            $table->string('jenis_stok', 12)->nullable();
            $table->unsignedInteger('stok')->nullable();
            $table->foreignId('status_kesiapan_id')->default(1)->constrained('ref_status_kesiapan');

            $table->string('url_sumber', 255)->nullable();
            $table->string('catatan_data', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
