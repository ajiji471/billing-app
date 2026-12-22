<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_melihat_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Langganan sekarang')
            ->assertSee('Family 10 Mbps')
            ->assertSee('Home 20 Mbps')
            ->assertSee('Home 30 Mbps')
            ->assertSee('Family 50 Mbps')
            ->assertSee('Jumlah pelanggan aktif')
            ->assertSee('Penilaian bulan ini')
            ->assertSee('Penilaian selama ini')
            ->assertDontSee('Penilaian dikirim pelanggan setelah tagihannya lunas.');
    }

    public function test_landing_menautkan_cta_ke_pendaftaran_dan_login(): void
    {
        $this->get('/')
            ->assertSee(route('register'))
            ->assertSee(route('login'));
    }

    public function test_admin_yang_login_diarahkan_ke_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '6281288888888']);

        $this->actingAs($admin)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_customer_yang_login_diarahkan_ke_tagihan_saya(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '6281234567890']);

        $this->actingAs($customer)->get('/')->assertRedirect(route('billing.my'));
    }
}
