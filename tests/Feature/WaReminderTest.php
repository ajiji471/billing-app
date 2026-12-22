<?php

namespace Tests\Feature;

use App\Actions\TemplateRenderer;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaReminderTest extends TestCase
{
    use RefreshDatabase;

    private function customerWithUnpaidInvoice(string $number = 'INV-WA-001', ?string $status = 'unpaid'): Invoice
    {
        $user = User::factory()->create(['role' => 'customer']);
        $customer = Customer::create([
            'user_id' => $user->id,
            'package_id' => Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000])->id,
            'phone' => '62881010213208',
            'address' => 'Jl. Test No. 1',
            'status' => 'active',
            'start_date' => now()->startOfMonth(),
        ]);

        return Invoice::create([
            'customer_id' => $customer->id,
            'number' => $number,
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 200000,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'published_at' => now(),
        ]);
    }

    public function test_command_mengirim_invoice_belum_bayar_yang_belum_dikirim_hari_ini(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $this->customerWithUnpaidInvoice();

        $this->artisan('wa:send-reminders')->assertSuccessful();

        $message = WaMessage::first();
        $this->assertNotNull($message);
        $this->assertSame('62881010213208', $message->phone);
        $this->assertSame('sent', $message->status);
        $this->assertNotNull($message->sent_at);
        $this->assertSame(1, ActivityLog::where('action', 'wa_message_sent')->count());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.fonnte.com/send'));
    }

    public function test_invoice_sudah_dikirim_hari_ini_tidak_dikirim_ulang(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $invoice = $this->customerWithUnpaidInvoice();

        $this->artisan('wa:send-reminders');
        $this->assertSame(1, WaMessage::count());

        $this->artisan('wa:send-reminders');
        $this->assertSame(1, WaMessage::count());
    }

    public function test_invoice_paid_tidak_dikirim(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $this->customerWithUnpaidInvoice('INV-PAID-001', 'paid');

        $this->artisan('wa:send-reminders');

        $this->assertSame(0, WaMessage::count());
    }

    public function test_reminders_enabled_0_menghentikan_command(): void
    {
        Setting::updateOrCreate(['key' => 'wa_reminders_enabled'], ['value' => '0']);
        $this->customerWithUnpaidInvoice();

        $this->artisan('wa:send-reminders')->assertSuccessful();

        $this->assertSame(0, WaMessage::count());
    }

    public function test_force_mengirim_ulang_meski_sudah_kirim_hari_ini(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $this->customerWithUnpaidInvoice();

        $this->artisan('wa:send-reminders --force');

        $this->assertSame(1, WaMessage::count());
    }

    public function test_api_gagal_menandai_failed_dengan_error(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['reason' => 'boom'], 500)]);
        $this->customerWithUnpaidInvoice();

        $this->artisan('wa:send-reminders');

        $message = WaMessage::first();
        $this->assertSame('failed', $message->status);
        $this->assertStringContainsString('boom', $message->error);
        $this->assertSame(1, ActivityLog::where('action', 'wa_message_failed')->count());
    }

    public function test_template_render_menukar_variabel(): void
    {
        Setting::updateOrCreate(['key' => 'wa_template_tagihan'], ['value' => '{nama}|{no_invoice}|Rp{nominal}|{jatuh_tempo}']);
        $this->customerWithUnpaidInvoice('INV-RENDER-001');

        $invoice = Invoice::where('number', 'INV-RENDER-001')->firstOrFail();
        $rendered = (new TemplateRenderer)->render($invoice);

        $this->assertStringContainsString($invoice->customer->user->name, $rendered);
        $this->assertStringContainsString('INV-RENDER-001', $rendered);
        $this->assertStringContainsString('Rp200.000', $rendered);
        $this->assertStringContainsString($invoice->due_date->format('d/m/Y'), $rendered);
    }
}
