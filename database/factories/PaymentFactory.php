<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => null,
            'method' => 'transfer',
            'amount' => 150000,
            'fee' => 0,
            'proof_path' => null,
            'status' => 'pending',
            'submitted_at' => now(),
        ];
    }
}
