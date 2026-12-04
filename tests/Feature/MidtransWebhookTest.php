<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function makePayment(string $status = 'pending', ?string $transactionStatus = null): Payment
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

    private function payload(Payment $payment, string $transactionStatus, string $statusCode, string $grossAmount, ?string $signature = null): array
    {
        $orderId = $payment->midtrans_order_id;
        $signature ??= hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-test-key');

        return [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'transaction_status' => $transactionStatus,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
        ];
    }

    public function test_webhook_signature_salah_ditolak(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'capture', '200', '155500', 'signature-palsu',
        ))->assertForbidden();
    }

    public function test_webhook_order_tidak_dikenal_404(): void
    {
        $payment = $this->makePayment();
        $payload = $this->payload($payment, 'capture', '200', '155500');
        $payload['order_id'] = 'MT-UNKNOWN-0';
        $payload['signature_key'] = hash('sha512', 'MT-UNKNOWN-0'.'200'.'155500'.'SB-Mid-test-key');

        $this->postJson(route('webhook.midtrans'), $payload)->assertNotFound();
    }

    public function test_webhook_nominal_tidak_cocok_ditolak(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'capture', '200', '150000',
        ))->assertStatus(400);
    }

    public function test_webhook_sukses_pelunasan(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'capture', '200', '155500',
        ))->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->raw_payload);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
        $this->assertNotNull($payment->invoice->fresh()->paid_at);
        $this->assertSame(1, ActivityLog::where('action', 'payment_paid')->count());
    }

    public function test_webhook_gross_amount_desimal_ala_midtrans_diterima(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'settlement', '200', '155500.00',
        ))->assertOk();

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
    }

    public function test_webhook_idempotent_tidak_update_dua_kali(): void
    {
        $payment = $this->makePayment();
        $payload = $this->payload($payment, 'settlement', '200', '155500');

        $this->postJson(route('webhook.midtrans'), $payload)->assertOk();
        $paidAt = $payment->invoice->fresh()->paid_at;
        $this->postJson(route('webhook.midtrans'), $payload)->assertOk();

        $this->assertSame($paidAt->toDateTimeString(), $payment->invoice->fresh()->paid_at->toDateTimeString());
        $this->assertSame(1, ActivityLog::where('action', 'payment_paid')->count());
    }

    public function test_webhook_gagal_membuat_payment_failed(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'expire', '202', '155500',
        ))->assertOk();

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertSame(1, ActivityLog::where('action', 'payment_failed')->count());
    }

    public function test_webhook_status_tidak_dikenal_tanpa_perubahan(): void
    {
        $payment = $this->makePayment();

        $this->postJson(route('webhook.midtrans'), $this->payload(
            $payment, 'pending', '201', '155500.00',
        ))->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertSame(0, ActivityLog::count());
    }
}
