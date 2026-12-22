<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use App\Models\WaMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardReminderTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function unpaidInvoice(string $number = 'INV-DASH-001'): Invoice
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
            'status' => 'unpaid',
            'published_at' => now(),
        ]);
    }

    public function test_ingatkan_per_baris_mengirim_langsung(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $invoice = $this->unpaidInvoice();

        Livewire::actingAs($this->admin())
            ->test(Dashboard::class)
            ->call('remind', $invoice->id);

        $message = WaMessage::first();
        $this->assertSame($invoice->id, $message->invoice_id);
        $this->assertSame('sent', $message->status);
    }

    public function test_ingatkan_mengirim_ulang_meski_sudah_ada_pesan_hari_ini(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $invoice = $this->unpaidInvoice();

        $component = Livewire::actingAs($this->admin())
            ->test(Dashboard::class);

        $component->call('remind', $invoice->id);
        $component->call('remind', $invoice->id);

        $this->assertSame(2, WaMessage::count());
    }

    public function test_kirim_semua_mengirim_ke_semua_tagihan_belum_dibayar(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $this->unpaidInvoice('INV-DASH-001');
        $this->unpaidInvoice('INV-DASH-002');

        Livewire::actingAs($this->admin())
            ->test(Dashboard::class)
            ->call('remindAll');

        $this->assertSame(2, WaMessage::count());
    }

    public function test_guest_customer_dilarang_akses_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('dashboard'))->assertForbidden();
    }

    public function test_remind_terbaca_di_log_activity(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['id' => '123'])]);
        $invoice = $this->unpaidInvoice();

        Livewire::actingAs($this->admin())
            ->test(Dashboard::class)
            ->call('remind', $invoice->id);

        $this->assertSame(1, ActivityLog::where('action', 'wa_message_sent')->count());
    }
}
