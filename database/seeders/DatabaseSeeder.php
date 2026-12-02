<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Pemilik Usaha',
            'phone' => '6281288888888',
            'password' => 'rahasia-admin',
            'role' => 'admin',
            'phone_verified_at' => now(),
        ]);

        Package::create(['name' => 'Family 10 Mbps', 'speed' => '10 Mbps', 'price' => 150000]);
        Package::create(['name' => 'Family 50 Mbps', 'speed' => '50 Mbps', 'price' => 250000]);
        Package::create(['name' => 'Business 100 Mbps', 'speed' => '100 Mbps', 'price' => 500000, 'is_active' => false]);
    }
}
