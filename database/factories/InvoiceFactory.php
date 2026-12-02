<?php

namespace Database\Factories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => null,
            'number' => 'INV-'.now()->format('Ym').'-'.random_int(1, 999),
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 150000,
            'due_date' => now()->endOfMonth(),
            'status' => 'unpaid',
            'paid_at' => null,
        ];
    }
}
