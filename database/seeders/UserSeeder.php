<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['name' => 'Rina Pelanggan', 'email' => 'user@rbw.test', 'role' => User::USER],
            ['name' => 'Budi Santoso', 'email' => 'budi@rbw.test', 'role' => User::USER],
            ['name' => 'Sari Dewi', 'email' => 'sari@rbw.test', 'role' => User::USER],
            ['name' => 'Admin Rumah Batik', 'email' => 'admin@rbw.test', 'role' => User::ADMIN],
        ];

        foreach ($akun as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data + ['password' => 'password'],
            );
        }
    }
}
