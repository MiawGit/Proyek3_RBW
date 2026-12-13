<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Pembeli Tester', 'email' => 'user@rbw.test', 'role' => User::USER],
            ['name' => 'Admin Tester', 'email' => 'admin@rbw.test', 'role' => User::ADMIN],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account + ['password' => 'password'],
            );
        }
    }
}
