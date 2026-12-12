<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_seri', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
        });

        Schema::create('ref_jenis', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
        });

        Schema::create('ref_motif', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
        });

        Schema::create('ref_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
        });

        Schema::create('ref_role', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 30)->unique();
            $table->string('keterangan', 200)->nullable();
        });

        Schema::create('ref_status_pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 40)->unique();
            $table->unsignedTinyInteger('urutan')->nullable();
        });

        Schema::create('ref_status_kesiapan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 40)->unique();
        });

        Schema::create('ref_tier_diskon', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('min_item');
            $table->decimal('persen_diskon', 5, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_tier_diskon');
        Schema::dropIfExists('ref_status_kesiapan');
        Schema::dropIfExists('ref_status_pesanan');
        Schema::dropIfExists('ref_role');
        Schema::dropIfExists('ref_bahan');
        Schema::dropIfExists('ref_motif');
        Schema::dropIfExists('ref_jenis');
        Schema::dropIfExists('ref_seri');
    }
};
