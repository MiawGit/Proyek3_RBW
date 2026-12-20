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
            TokoProdukSeeder::class,
            UserSeeder::class,
        ]);
    }
}
