<?php

namespace Database\Seeders;

use App\Models\Produk;
use App\Models\StatusKesiapan;
use Illuminate\Database\Seeder;

/**
 * Mengisi data stok awal untuk produk yang belum memiliki data stok
 * (kolom stok / jenis_stok masih NULL). Produk yang sudah punya stok tidak diubah,
 * jadi seeder ini aman dijalankan berulang.
 *
 * Nilai stok di sini adalah data contoh awal (3-8 per produk) dan bisa diubah
 * kapan saja lewat menu Admin/Staff -> Produk & Stok.
 *
 * Jalankan: php artisan db:seed --class=StokProdukSeeder
 */
class StokProdukSeeder extends Seeder
{
    public function run(): void
    {
        $siapDijualId = StatusKesiapan::where('nama', 'Siap Dijual')->value('id') ?? 4;

        $belumBerstok = Produk::whereNull('stok')->orderBy('id')->get();
        $diisi = 0;

        foreach ($belumBerstok as $i => $produk) {
            $produk->update([
                'jenis_stok' => 'Reguler',
                'stok' => (($i * 5 + 2) % 6) + 3, // pola 5, 4, 3, 8, 7, 6
                'status_kesiapan_id' => $produk->status_kesiapan_id === 1
                    ? $siapDijualId
                    : $produk->status_kesiapan_id,
            ]);

            $diisi++;
        }

        $this->command?->info("Stok produk diisi untuk {$diisi} produk.");
    }
}
