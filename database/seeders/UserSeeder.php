<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Rina Pelanggan', 'email' => 'customer@rbw.test', 'role' => User::CUSTOMER],
            ['name' => 'Dedi Staff', 'email' => 'staff@rbw.test', 'role' => User::STAFF],
            ['name' => 'Admin Rumah Batik', 'email' => 'admin@rbw.test', 'role' => User::ADMIN],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account + ['password' => 'password'],
            );
        }
    }
}
