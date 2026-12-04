<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SideMenuTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee(route('verify.index'))
            ->assertSee(route('settings.index'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get(route('dashboard'))->assertForbidden();
    }
}
