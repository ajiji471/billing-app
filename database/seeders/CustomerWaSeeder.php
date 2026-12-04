<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerWaSeeder extends Seeder
{
    /** Tagihan contoh untuk tes pesan otomatis ke WA 0881010213208 — idempoten. */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['phone' => '62881010213208'],
            [
                'name' => 'Bagus Kurnawan',
                'password' => 'rahasia123',
                'role' => 'customer',
                'phone_verified_at' => now(),
            ],
        );

        $package = Package::firstOrCreate(['name' => 'Home 20 Mbps'], ['speed' => '20 Mbps', 'price' => 200000]);

        $customer = Customer::firstOrCreate(
            ['user_id' => $user->id],
            [
                'package_id' => $package->id,
                'phone' => '62881010213208',
                'address' => 'Jl. Contoh WA Seeder No. 1',
                'status' => 'active',
                'approved_at' => now(),
                'installed_at' => now(),
                'start_date' => now()->startOfMonth(),
            ],
        );

        if ($customer->invoices()->where('status', 'unpaid')->exists()) {
            return;
        }

        $monthStart = now()->startOfMonth();

        Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-'.$monthStart->format('Ym').'-'.now()->timestamp,
            'period_start' => $monthStart->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'amount' => 200000,
            'due_date' => $monthStart->copy()->addDays(7)->toDateString(),
            'status' => 'unpaid',
        ]);
    }
}
