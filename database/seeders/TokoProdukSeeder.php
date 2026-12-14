<?php

namespace Database\Seeders;

use App\Models\TokoProduk;
use Illuminate\Database\Seeder;

class TokoProdukSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/produk.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($data as $baris) {
            TokoProduk::firstOrCreate(['slug' => $baris['slug']], $baris);
        }
    }
}
