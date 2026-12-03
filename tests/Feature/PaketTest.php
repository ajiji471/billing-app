<?php

namespace Tests\Feature;

use App\Livewire\PaketIndex;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaketTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function package(string $name = 'Home 20 Mbps', string $speed = '20 Mbps', int $price = 200000, bool $active = true): Package
    {
        return Package::create([
            'name' => $name,
            'speed' => $speed,
            'price' => $price,
            'is_active' => $active,
        ]);
    }

    private function subscriber(Package $package, string $status = 'active'): Customer
    {
        $user = User::factory()->create(['role' => 'customer']);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => $user->phone,
            'address' => 'Jl. Contoh',
            'status' => $status,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('packages.index'))->assertRedirect(route('login'));
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('packages.index'))->assertForbidden();
    }

    public function test_admin_sees_package_list(): void
    {
        $package = $this->package();
        $this->subscriber($package);

        $this->actingAs($this->admin())
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee('Home 20 Mbps')
            ->assertSee('20 Mbps')
            ->assertSee('Rp 200.000')
            ->assertSee('pelanggan');
    }

    public function test_search_filters_by_name_or_speed(): void
    {
        $this->package('Basic', '10 Mbps', 100000);
        $this->package('Pro', '50 Mbps', 300000);

        Livewire::actingAs($this->admin())
            ->test(PaketIndex::class)
            ->set('search', 'Basic')
            ->assertSee('Basic')
            ->assertDontSee('Pro')
            ->set('search', '50 Mbps')
            ->assertSee('Pro')
            ->assertDontSee('Basic');
    }

    public function test_status_chips_filter_packages(): void
    {
        $this->package('Aktif Paket', '20 Mbps', 200000, true);
        $this->package('Nonaktif Paket', '30 Mbps', 250000, false);

        Livewire::actingAs($this->admin())
            ->test(PaketIndex::class)
            ->set('status', 'active')
            ->assertSee('Aktif Paket')
            ->assertDontSee('Nonaktif Paket')
            ->set('status', 'inactive')
            ->assertSee('Nonaktif Paket')
            ->assertDontSee('Aktif Paket');
    }

    public function test_subscriber_count_only_counts_active_customers(): void
    {
        $package = $this->package();
        $this->subscriber($package, 'active');
        $this->subscriber($package, 'pending');

        Livewire::actingAs($this->admin())
            ->test(PaketIndex::class)
            ->assertSee('1 pelanggan')
            ->assertDontSee('2 pelanggan');
    }

    public function test_list_is_paginated_ten_per_page(): void
    {
        foreach (range(1, 11) as $i) {
            $this->package("Paket {$i}", '10 Mbps', 100000);
        }

        Livewire::actingAs($this->admin())
            ->test(PaketIndex::class)
            ->assertViewHas('packages', fn ($packages) => $packages->count() === 10);
    }
}
