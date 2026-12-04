<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SideMenuTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function placeholderPages(): array
    {
        return [
            'reports.index' => 'Laporan',
            'settings.index' => 'Pengaturan',
        ];
    }

    public function test_admin_can_open_every_placeholder_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ($this->placeholderPages() as $routeName => $heading) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee("Ini halaman {$heading}");
        }
    }

    public function test_sidebar_lists_every_menu_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee(route('dashboard'))
            ->assertSee(route('pendaftaran.index'))
            ->assertSee(route('customers.index'))
            ->assertSee(route('packages.index'))
            ->assertSee(route('invoices.index'))
            ->assertSee(route('verify.index'));

        foreach (array_keys($this->placeholderPages()) as $routeName) {
            $response->assertSee(route($routeName));
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (array_keys($this->placeholderPages()) as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        foreach (array_keys($this->placeholderPages()) as $routeName) {
            $this->actingAs($customer)->get(route($routeName))->assertForbidden();
        }
    }
}
