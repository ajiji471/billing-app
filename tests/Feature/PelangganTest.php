<?php

namespace Tests\Feature;

use App\Livewire\PelangganIndex;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PelangganTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function package(): Package
    {
        return Package::firstOrCreate(
            ['name' => 'Home 20 Mbps'],
            ['speed' => '20 Mbps', 'price' => 200000],
        );
    }

    private function customer(string $name, string $phone, string $status = 'active', ?string $startDate = null): Customer
    {
        $user = User::factory()->create(['name' => $name, 'phone' => $phone, 'role' => 'customer']);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $this->package()->id,
            'phone' => $phone,
            'address' => 'Jl. Contoh',
            'status' => $status,
            'start_date' => $startDate,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('customers.index'))->assertForbidden();
    }

    public function test_admin_sees_customer_list(): void
    {
        $this->customer('Andi Wijaya', '6281200000001', 'active', '2025-01-10');

        $this->actingAs($this->admin())
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertSee('WA 6281200000001')
            ->assertSee('20 Mbps')
            ->assertSee('Rp 200.000')
            ->assertSee('https://wa.me/6281200000001', false);
    }

    public function test_search_filters_by_name_or_phone(): void
    {
        $this->customer('Andi Wijaya', '6281200000001');
        $this->customer('Dian Permata', '6281200000002');

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->set('search', 'Dian')
            ->assertSee('Dian Permata')
            ->assertDontSee('Andi Wijaya')
            ->set('search', '6281200000001')
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Dian Permata');
    }

    public function test_status_chips_filter_customers(): void
    {
        $this->customer('Andi Wijaya', '6281200000001', 'active');
        $this->customer('Dian Permata', '6281200000002', 'pending');

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->set('status', 'pending')
            ->assertSee('Dian Permata')
            ->assertDontSee('Andi Wijaya')
            ->set('status', 'active')
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Dian Permata');
    }

    public function test_overdue_chip_shows_customers_with_past_due_invoice(): void
    {
        $budi = $this->customer('Budi Santoso', '6281200000003', 'active');
        $this->customer('Lina Marlina', '6281200000004', 'active');

        Invoice::create([
            'customer_id' => $budi->id,
            'number' => 'INV-TEST-001',
            'period_start' => now()->subMonth()->startOfMonth(),
            'period_end' => now()->subMonth()->endOfMonth(),
            'amount' => 200000,
            'due_date' => now()->subDays(3),
            'status' => 'unpaid',
            'published_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->set('status', 'overdue')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Lina Marlina');
    }

    public function test_list_is_paginated_ten_per_page(): void
    {
        foreach (range(1, 11) as $i) {
            $this->customer("Pelanggan {$i}", '62812000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->assertViewHas('customers', fn ($customers) => $customers->count() === 10);
    }
}
