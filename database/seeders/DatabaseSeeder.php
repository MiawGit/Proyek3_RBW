<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RefSeeder::class,
            ProdukSeeder::class,
            StokProdukSeeder::class,
            UserSeeder::class,
            PaketSeeder::class,
            PesananSeeder::class,
        ]);
    }
}
