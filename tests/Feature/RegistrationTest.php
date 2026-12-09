<?php

namespace Tests\Feature;

use App\Livewire\AdminLogin;
use App\Livewire\KonfirmasiPemasangan;
use App\Livewire\PendaftaranDetail;
use App\Livewire\PendaftaranIndex;
use App\Livewire\RegisterWizard;
use App\Models\Customer;
use App\Models\OtpCode;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function package(): Package
    {
        return Package::create(['name' => 'Paket 10M', 'speed' => '10 Mbps', 'price' => 150000]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'phone' => '6281111111111']);
    }

    private function otpFor(string $phone, string $code = '123456', string $purpose = 'register'): void
    {
        OtpCode::create([
            'phone' => $phone,
            'purpose' => $purpose,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    public function test_full_registration_creates_pending_customer(): void
    {
        $pkg = $this->package();

        Livewire::test(RegisterWizard::class)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('nextStep')
            ->assertSet('step', 2)
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $pkg->id)
            ->set('notes', 'Dekat masjid')
            ->call('nextStep')
            ->assertSet('step', 3)
            ->call('submit')
            ->assertSet('submitted', true);

        $this->assertDatabaseHas('users', ['phone' => '6281234567890', 'role' => 'customer']);
        $this->assertTrue(Hash::check('rahasia123', User::where('phone', '6281234567890')->first()->password));
        $this->assertDatabaseHas('customers', ['status' => 'pending', 'package_id' => $pkg->id, 'address' => 'Jl. Merdeka No. 12']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'registered']);
    }

    public function test_registration_requires_matching_password(): void
    {
        Livewire::test(RegisterWizard::class)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'beda12345')
            ->call('nextStep')
            ->assertSet('step', 1)
            ->assertHasErrors('password');
    }

    public function test_registration_rejects_short_password(): void
    {
        Livewire::test(RegisterWizard::class)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('password', 'pendek')
            ->set('password_confirmation', 'pendek')
            ->call('nextStep')
            ->assertSet('step', 1)
            ->assertHasErrors('password');
    }

    public function test_duplicate_phone_rejected(): void
    {
        User::factory()->create(['phone' => '6281234567890']);

        Livewire::test(RegisterWizard::class)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('nextStep')
            ->assertSet('step', 1)
            ->assertHasErrors('phone');
    }

    public function test_admin_can_approve_then_mark_installed(): void
    {
        $admin = $this->admin();
        $customer = Customer::create([
            'package_id' => $this->package()->id,
            'phone' => '6281234567890',
            'address' => 'Jl. A',
            'status' => 'pending',
            'install_token' => 'tok-abc',
        ]);

        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['customer' => $customer])
            ->call('approve')
            ->assertSet('customer.status', 'approved');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'status' => 'approved']);
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'approved']);

        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['customer' => $customer->fresh()])
            ->call('markInstalled');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'status' => 'active']);
        $this->assertNotNull(Customer::find($customer->id)->start_date);
    }

    public function test_admin_can_reject_with_reason(): void
    {
        $admin = $this->admin();
        $customer = Customer::create([
            'package_id' => $this->package()->id,
            'phone' => '6281234567890',
            'address' => 'Jl. A',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['customer' => $customer])
            ->set('rejectReason', 'Di luar area jangkauan')
            ->call('reject');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'status' => 'rejected', 'reject_reason' => 'Di luar area jangkauan']);
    }

    public function test_reject_requires_reason(): void
    {
        $admin = $this->admin();
        $customer = Customer::create([
            'package_id' => $this->package()->id,
            'phone' => '6281234567890',
            'address' => 'Jl. A',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['customer' => $customer])
            ->call('reject')
            ->assertHasErrors('rejectReason')
            ->assertSee('Alasan penolakan wajib diisi.');
    }

    public function test_approve_generates_install_token_when_missing(): void
    {
        $admin = $this->admin();
        $customer = Customer::create([
            'package_id' => $this->package()->id,
            'phone' => '6281234567890',
            'address' => 'Jl. A',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(PendaftaranDetail::class, ['customer' => $customer])
            ->call('approve');

        $customer->refresh();

        $this->assertNotNull($customer->install_token);
        $this->actingAs($admin)
            ->get(route('pendaftaran.detail', $customer))
            ->assertOk()
            ->assertSee(route('install.confirm', $customer->install_token));
    }

    public function test_install_confirmation_by_token(): void
    {
        $customer = Customer::create([
            'package_id' => $this->package()->id,
            'phone' => '6281234567890',
            'address' => 'Jl. A',
            'status' => 'approved',
            'install_token' => 'tok-valid',
        ]);

        Livewire::test(KonfirmasiPemasangan::class, ['token' => 'tok-valid'])
            ->call('confirm')
            ->assertSet('done', true);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'status' => 'active']);
    }

    public function test_invalid_install_token_shows_invalid(): void
    {
        Livewire::test(KonfirmasiPemasangan::class, ['token' => 'salah'])
            ->assertSet('invalid', true);
    }

    public function test_guest_cannot_access_pendaftaran(): void
    {
        $this->get(route('pendaftaran.index'))->assertRedirect(route('login'));
    }

    public function test_customer_role_forbidden_on_pendaftaran(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '6281234567891']);

        $this->actingAs($customer)->get(route('pendaftaran.index'))->assertForbidden();
    }

    public function test_pendaftaran_list_shows_filtered_status(): void
    {
        $admin = $this->admin();
        $pkg = $this->package();
        Customer::create(['package_id' => $pkg->id, 'phone' => '6281234567890', 'address' => 'A', 'status' => 'pending']);
        Customer::create(['package_id' => $pkg->id, 'phone' => '6281234567892', 'address' => 'B', 'status' => 'active']);

        Livewire::actingAs($admin)
            ->test(PendaftaranIndex::class)
            ->assertSee('6281234567890')
            ->assertDontSee('6281234567892');
    }

    public function test_registration_rejects_inactive_package(): void
    {
        $pkg = Package::create(['name' => 'Paket Lama', 'speed' => '10 Mbps', 'price' => 150000, 'is_active' => false]);

        Livewire::test(RegisterWizard::class)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('nextStep')
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $pkg->id)
            ->call('nextStep')
            ->assertSet('step', 2)
            ->assertHasErrors('packageId');
    }

    public function test_password_login_rate_limited_after_failed_attempts(): void
    {
        User::factory()->create(['role' => 'customer', 'phone' => '6281234567890', 'password' => 'benar12345']);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(AdminLogin::class)
                ->set('mode', 'customer')
                ->set('phone', '081234567890')
                ->set('password', 'salah12345')
                ->call('loginAsCustomer')
                ->assertHasErrors('password');
        }

        // Ke-6: password benar pun ditolak oleh throttle -> user tidak login.
        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '081234567890')
            ->set('password', 'benar12345')
            ->call('loginAsCustomer');

        $this->assertGuest();
    }

    public function test_admin_can_login_with_otp(): void
    {
        $admin = $this->admin();

        Livewire::test(AdminLogin::class)
            ->set('phone', '081111111111')
            ->call('sendCode')
            ->assertSet('codeSent', true);

        $this->otpFor('6281111111111', '123456', 'login');

        Livewire::test(AdminLogin::class, ['phone' => '081111111111', 'codeSent' => true])
            ->set('code', '123456')
            ->call('verify')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }
}
