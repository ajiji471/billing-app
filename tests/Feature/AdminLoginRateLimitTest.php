<?php

namespace Tests\Feature;

use App\Livewire\AdminLogin;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_are_rejected_while_rate_limit_is_hit(): void
    {
        $this->makeActiveCustomer('6281277889900', 'rahasia123');
        $key = 'login-password:6281277889900|'.request()->ip();

        // Loloskan limit lewat 5x percobaan (batas tooManyAttempts = 5).
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 3600);
        }
        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5));

        // Password benar pun ditolak selama kunci aktif -> user tidak login.
        Livewire::test(AdminLogin::class)
            ->set('phone', '081277889900')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer');

        $this->assertGuest();
    }

    public function test_successful_login_clears_the_rate_limit(): void
    {
        $this->makeActiveCustomer('6281277889900', 'rahasia123');

        Livewire::test(AdminLogin::class)
            ->set('phone', '081277889900')
            ->set('password', 'salah123')
            ->call('loginAsCustomer')
            ->assertHasErrors('password');

        Livewire::test(AdminLogin::class)
            ->set('phone', '081277889900')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer')
            ->assertRedirect(route('billing.my'));

        // Setelah login sukses, kunci dibersihkan: bukan lagi throttle yang menahan.
        $key = 'login-password:6281277889900|'.request()->ip();
        $this->assertFalse(RateLimiter::tooManyAttempts($key, 5));
    }

    private function makeActiveCustomer(string $phone, string $password): Customer
    {
        $user = User::factory()->create([
            'name' => 'Pelanggan Uji',
            'phone' => $phone,
            'role' => 'customer',
            'password' => $password,
        ]);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => Package::firstOrCreate(
                ['name' => 'Home 20 Mbps'],
                ['speed' => '20 Mbps', 'price' => 200000],
            )->id,
            'phone' => $phone,
            'address' => 'Jl. Contoh',
            'status' => 'active',
        ]);
    }
}
