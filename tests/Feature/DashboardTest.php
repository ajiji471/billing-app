<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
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
            ->assertSee('Iwan Setiawan')
            ->assertSee('x-intersect.once');

        $html = (string) $this->actingAs($admin)->get('/dashboard')->getContent();
        $this->assertSame(7, substr_count($html, 'x-intersect.once'));
    }

    public function test_all_admin_pages_render_with_scroll_reveal(): void
    {
        Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 200000]);

        $admin = User::factory()->create(['role' => 'admin', 'phone' => '6281111111111']);

        foreach ([
            route('customers.index'),
            route('packages.index'),
            route('invoices.index'),
            route('verify.index'),
            route('pendaftaran.index'),
            route('settings.index'),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('x-intersect.once');
        }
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
