<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-test-key']);
        config(['services.midtrans.is_production' => false]);
    }

    private function makePayment(string $status = 'pending'): Payment
    {
        $user = User::factory()->create(['phone' => '6281234567890', 'role' => 'customer']);
        $customer = Customer::create([
            'user_id' => $user->id,
            'package_id' => Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000])->id,
            'phone' => '6281234567890',
            'address' => 'Jl. Test No. 1',
            'status' => 'active',
            'start_date' => now()->startOfMonth(),
        ]);
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-2026-12-001',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 150000,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => 'unpaid',
            'published_at' => now(),
        ]);

        return Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-INV-2026-12-001-1',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    private function fakeMidtransStatus(string $transactionStatus): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => $transactionStatus,
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);
    }

    private function payload(Payment $payment): array
    {
        return ['order_id' => $payment->midtrans_order_id];
    }

    public function test_webhook_order_tidak_dikenal_404(): void
    {
        $this->fakeMidtransStatus('settlement');

        $this->postJson(route('webhook.midtrans'), ['order_id' => 'MT-UNKNOWN-0'])
            ->assertNotFound();
    }

    public function test_webhook_verifikasi_status_ke_midtrans_lalu_lunas(): void
    {
        $payment = $this->makePayment();
        $this->fakeMidtransStatus('settlement');

        $this->postJson(route('webhook.midtrans'), $this->payload($payment))->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->raw_payload);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
        $this->assertNotNull($payment->invoice->fresh()->paid_at);
        $this->assertSame(1, ActivityLog::where('action', 'payment_paid')->count());
    }

    public function test_webhook_idempotent_tidak_update_dua_kali(): void
    {
        $payment = $this->makePayment();
        $this->fakeMidtransStatus('settlement');
        $payload = $this->payload($payment);

        $this->postJson(route('webhook.midtrans'), $payload)->assertOk();
        $paidAt = $payment->invoice->fresh()->paid_at;
        $this->postJson(route('webhook.midtrans'), $payload)->assertOk();

        $this->assertSame($paidAt->toDateTimeString(), $payment->invoice->fresh()->paid_at->toDateTimeString());
        $this->assertSame(1, ActivityLog::where('action', 'payment_paid')->count());
    }

    public function test_webhook_gagal_membuat_payment_failed(): void
    {
        $payment = $this->makePayment();
        $this->fakeMidtransStatus('expire');

        $this->postJson(route('webhook.midtrans'), $this->payload($payment))->assertOk();

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertSame(1, ActivityLog::where('action', 'payment_failed')->count());
    }

    public function test_webhook_status_tidak_dikenal_tanpa_perubahan(): void
    {
        $payment = $this->makePayment();
        $this->fakeMidtransStatus('pending');

        $this->postJson(route('webhook.midtrans'), $this->payload($payment))->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_webhook_order_tidak_ada_di_midtrans_tanpa_perubahan(): void
    {
        $payment = $this->makePayment();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '404',
                'status_message' => 'Transaction doesn\'t exist.',
            ], 200),
        ]);

        $this->postJson(route('webhook.midtrans'), $this->payload($payment))->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertSame(0, ActivityLog::count());
    }
}
