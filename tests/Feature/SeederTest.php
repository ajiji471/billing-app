<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_is_idempotent(): void
    {
        $this->seed();

        $counts = [
            'invoices' => Invoice::count(),
            'customers' => Customer::count(),
            'payments' => Payment::count(),
        ];

        $this->seed();

        $this->assertSame($counts['invoices'], Invoice::count());
        $this->assertSame($counts['customers'], Customer::count());
        $this->assertSame($counts['payments'], Payment::count());
    }

    public function test_seed_creates_expected_volumes(): void
    {
        $this->seed();

        $this->assertSame(24, Customer::where('status', 'active')->count());
        $this->assertSame(
            5,
            Invoice::where('status', '!=', 'paid')
                ->whereBetween('period_start', [now()->startOfMonth(), now()->endOfMonth()])
                ->count() - 2,
        );
        $this->assertSame(5, Payment::where('status', 'pending_verification')->count());
        $this->assertSame(2, Payment::where('proof_path', 'like', 'proofs/dummy-tf-%')->count());
        $this->assertSame(4, Customer::where('status', 'pending')->count());
        $this->assertSame(1, Customer::where('status', 'approved')->count());
        $this->assertSame(1, Customer::where('status', 'rejected')->count());
    }
}
