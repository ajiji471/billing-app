<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Akun admin awal — aman dijalankan berulang. */
    public function run(): void
    {
        User::firstOrCreate(
            ['phone' => '6281288888888'],
            [
                'name' => 'Budi Santoso',
                'password' => 'rahasia-admin',
                'role' => 'admin',
                'phone_verified_at' => now(),
            ],
        );
    }
}
