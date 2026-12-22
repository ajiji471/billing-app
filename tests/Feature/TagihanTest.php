<?php

namespace Tests\Feature;

use App\Livewire\TagihanIndex;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class TagihanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function invoice(
        string $number,
        string $customerName,
        string $status = 'unpaid',
        int $amount = 150000,
        ?string $periodStart = null,
        ?string $dueDate = null,
        ?string $paidAt = null,
    ): Invoice {
        $package = Package::firstOrCreate(
            ['name' => 'Home 20 Mbps'],
            ['speed' => '20 Mbps', 'price' => 200000],
        );

        $user = User::factory()->create(['name' => $customerName, 'role' => 'customer']);

        $customer = Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => fake()->unique()->numerify('62812########'),
            'address' => 'Jl. Contoh',
            'status' => 'active',
        ]);

        $start = $periodStart ? Carbon::parse($periodStart) : now()->startOfMonth();

        return Invoice::create([
            'customer_id' => $customer->id,
            'number' => $number,
            'period_start' => $start->toDateString(),
            'period_end' => $start->copy()->endOfMonth()->toDateString(),
            'amount' => $amount,
            'due_date' => $dueDate ?? now()->addDays(7)->toDateString(),
            'status' => $status,
            'paid_at' => $paidAt ?? ($status === 'paid' ? now() : null),
            'published_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('invoices.index'))->assertRedirect(route('login'));
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('invoices.index'))->assertForbidden();
    }

    public function test_admin_sees_invoice_list(): void
    {
        $this->invoice('INV-2026-11-001', 'Andi Wijaya');

        $this->actingAs($this->admin())
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('INV-2026-11-001')
            ->assertSee('Andi Wijaya')
            ->assertSee('20 Mbps')
            ->assertSee('Rp 150.000')
            ->assertSee('Belum bayar');
    }

    public function test_search_filters_by_number_or_customer_name(): void
    {
        $this->invoice('INV-2026-11-001', 'Andi Wijaya');
        $this->invoice('INV-2026-11-002', 'Sari Melati');

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->set('search', 'INV-2026-11-002')
            ->assertSee('Sari Melati')
            ->assertDontSee('Andi Wijaya')
            ->set('search', 'Andi')
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Sari Melati');
    }

    public function test_status_chips_filter_invoices(): void
    {
        $this->invoice('INV-2026-11-001', 'Invoice Lunas', 'paid');
        $this->invoice('INV-2026-11-002', 'Invoice Menunggu', 'pending_verification');
        $this->invoice('INV-2026-11-003', 'Invoice Belum Bayar', 'unpaid');

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->set('status', 'paid')
            ->assertSee('Invoice Lunas')
            ->assertDontSee('Invoice Menunggu')
            ->assertDontSee('Invoice Belum Bayar')
            ->set('status', 'pending_verification')
            ->assertSee('Invoice Menunggu')
            ->assertDontSee('Invoice Lunas')
            ->set('status', 'unpaid')
            ->assertSee('Invoice Belum Bayar')
            ->assertDontSee('Invoice Lunas');
    }

    public function test_overdue_chip_only_shows_unpaid_invoices_past_due(): void
    {
        $this->invoice('INV-2026-11-001', 'Menunggak', 'unpaid', dueDate: now()->subDay()->toDateString());
        $this->invoice('INV-2026-11-002', 'Sudah Lunas', 'paid', dueDate: now()->subDay()->toDateString());
        $this->invoice('INV-2026-11-003', 'Belum Jatuh Tempo', 'unpaid', dueDate: now()->addDay()->toDateString());

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->set('status', 'overdue')
            ->assertSee('Menunggak')
            ->assertDontSee('Sudah Lunas')
            ->assertDontSee('Belum Jatuh Tempo');
    }

    public function test_this_month_chip_filters_by_period_start(): void
    {
        $this->invoice('INV-2026-11-001', 'Bulan Ini', periodStart: now()->startOfMonth()->toDateString());
        $this->invoice('INV-2026-11-002', 'Bulan Lalu', periodStart: now()->subMonth()->startOfMonth()->toDateString());

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->set('status', 'this_month')
            ->assertSee('Bulan Ini')
            ->assertDontSee('Bulan Lalu');
    }

    public function test_subtitle_counts_current_month_invoices_and_paid_amount(): void
    {
        $this->invoice('INV-2026-11-001', 'Lunas Satu', 'paid', 100000);
        $this->invoice('INV-2026-11-002', 'Lunas Dua', 'paid', 150000);
        $this->invoice('INV-2026-11-003', 'Belum Bayar', 'unpaid', 50000);
        $this->invoice(
            'INV-2026-10-001',
            'Lunas Bulan Lalu',
            'paid',
            300000,
            periodStart: now()->subMonth()->startOfMonth()->toDateString(),
            paidAt: now()->subMonth()->toDateString(),
        );

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->assertSee('3 tagihan bulan ini')
            ->assertSee('Rp 250.000');
    }

    public function test_list_is_paginated_ten_per_page(): void
    {
        foreach (range(1, 11) as $i) {
            $this->invoice("INV-2026-11-{$i}", "Pelanggan {$i}");
        }

        Livewire::actingAs($this->admin())
            ->test(TagihanIndex::class)
            ->assertViewHas('invoices', fn ($invoices) => $invoices->count() === 10);
    }
}
