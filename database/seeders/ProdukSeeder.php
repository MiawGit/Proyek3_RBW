<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('seeders/data/produk.json');

        if (! is_file($file)) {
            $this->command?->warn('Data produk tidak ditemukan: '.$file);

            return;
        }

        $rows = json_decode(file_get_contents($file), true);

        if (! is_array($rows)) {
            $this->command?->error('Format data produk tidak valid.');

            return;
        }

        $now = now();
        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }
        unset($row);

        Produk::insert($rows);

        $this->command?->info('Produk tersimpan: '.count($rows));
    }
}
