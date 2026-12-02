<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_dashboard(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan',
            'phone' => '6289900000001',
            'role' => 'customer',
        ]);

        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
    }

    public function test_admin_dashboard_shows_kpi_from_seed(): void
    {
        $this->seed();

        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('4.850.000', false)
            ->assertSee('1.250.000', false)
            ->assertSee('Andi Wijaya')
            ->assertSee('Sari Melati')
            ->assertSee('Iwan Setiawan');
    }

    public function test_dashboard_numbers_match_seed(): void
    {
        $this->seed();

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $this->assertSame(
            4850000,
            Invoice::where('status', 'paid')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount'),
        );
        $this->assertSame(
            1250000,
            Invoice::where('status', '!=', 'paid')
                ->whereBetween('period_start', [$monthStart, $monthEnd])
                ->sum('amount'),
        );
        $this->assertSame(24, Customer::where('status', 'active')->count());
    }
}
