<?php

namespace Tests\Feature;

use App\Livewire\AdminLogin;
use App\Livewire\PelangganIndex;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PelangganAkunTest extends TestCase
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

    private function customer(string $name, string $phone, string $status = 'active'): Customer
    {
        $user = User::factory()->create(['name' => $name, 'phone' => $phone, 'role' => 'customer']);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $this->package()->id,
            'phone' => $phone,
            'address' => 'Jl. Contoh',
            'status' => $status,
        ]);
    }

    private function openCreateForm($component)
    {
        return $component->call('openCreate')
            ->set('name', 'Andi Wijaya')
            ->set('phone', '081234567890')
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $this->package()->id)
            ->set('customerStatus', 'active')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
    }

    public function test_customer_role_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '6281200000001']);

        $this->actingAs($customer)->get(route('customers.index'))->assertForbidden();
    }

    public function test_admin_sees_add_customer_button(): void
    {
        $this->actingAs($this->admin())
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Tambah pelanggan');
    }

    public function test_create_customer_and_account_then_login_with_password(): void
    {
        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->tap(fn ($component) => $this->openCreateForm($component))
            ->call('save')
            ->assertSet('showForm', false)
            ->assertSet('notice', 'Akun pelanggan ditambahkan.')
            ->assertSee('Andi Wijaya');

        $this->assertDatabaseHas('users', [
            'name' => 'Andi Wijaya',
            'phone' => '6281234567890',
            'role' => 'customer',
        ]);
        $this->assertDatabaseHas('customers', [
            'phone' => '6281234567890',
            'address' => 'Jl. Merdeka No. 12',
            'package_id' => $this->package()->id,
            'status' => 'active',
        ]);

        $user = User::where('phone', '6281234567890')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer')
            ->assertRedirect(route('billing.my'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_create_duplicate_phone_is_rejected(): void
    {
        $this->customer('Dian Permata', '6281234567890');

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->tap(fn ($component) => $this->openCreateForm($component))
            ->call('save')
            ->assertHasErrors(['phone' => 'unique']);

        $this->assertDatabaseMissing('customers', ['address' => 'Jl. Merdeka No. 12']);
    }

    public function test_create_invalid_phone_format_is_rejected(): void
    {
        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->call('openCreate')
            ->set('name', 'Andi Wijaya')
            ->set('phone', '12345')
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $this->package()->id)
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('save')
            ->assertHasErrors(['phone']);

        $this->assertDatabaseMissing('users', ['name' => 'Andi Wijaya']);
    }

    public function test_create_short_password_or_mismatch_is_rejected(): void
    {
        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->call('openCreate')
            ->set('name', 'Andi Wijaya')
            ->set('phone', '081234567890')
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $this->package()->id)
            ->set('password', 'pendek')
            ->set('password_confirmation', 'pendek')
            ->call('save')
            ->assertHasErrors(['password' => 'min']);

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->call('openCreate')
            ->set('name', 'Andi Wijaya')
            ->set('phone', '081234567890')
            ->set('address', 'Jl. Merdeka No. 12')
            ->set('packageId', $this->package()->id)
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'bukanrahasia')
            ->call('save')
            ->assertHasErrors(['password' => 'confirmed']);

        $this->assertDatabaseMissing('users', ['name' => 'Andi Wijaya']);
    }

    public function test_edit_customer_updates_user_and_customer(): void
    {
        $customer = $this->customer('Andi Wijaya', '6281234567890');
        $newPackage = Package::create(['name' => 'Home 50 Mbps', 'speed' => '50 Mbps', 'price' => 350000]);

        $component = Livewire::actingAs($this->admin())->test(PelangganIndex::class);
        $component->call('openEdit', $customer->id)
            ->assertSet('showForm', true)
            ->assertSet('name', 'Andi Wijaya');

        $component->set('name', 'Andi Wijaya Baru')
            ->set('phone', '081298765432')
            ->set('address', 'Jl. Baru No. 5')
            ->set('packageId', $newPackage->id)
            ->set('customerStatus', 'stopped')
            ->call('save')
            ->assertSet('notice', 'Akun pelanggan diperbarui.');

        $this->assertDatabaseHas('users', ['name' => 'Andi Wijaya Baru', 'phone' => '6281298765432']);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '6281298765432',
            'address' => 'Jl. Baru No. 5',
            'package_id' => $newPackage->id,
            'status' => 'stopped',
        ]);
    }

    public function test_edit_password_blank_keeps_old_and_filled_changes_it(): void
    {
        $customer = $this->customer('Andi Wijaya', '6281234567890');
        $customer->user->update(['password' => 'lama12345']);

        $component = Livewire::actingAs($this->admin())->test(PelangganIndex::class);
        $component->call('openEdit', $customer->id)
            ->call('save')
            ->assertSet('notice', 'Akun pelanggan diperbarui.');

        $this->assertTrue(Hash::check('lama12345', $customer->user->fresh()->password));

        $component->call('openEdit', $customer->id)
            ->set('password', 'baru12345')
            ->set('password_confirmation', 'baru12345')
            ->call('save');

        $this->assertTrue(Hash::check('baru12345', $customer->user->fresh()->password));
        $this->assertFalse(Hash::check('lama12345', $customer->user->fresh()->password));
    }

    public function test_delete_customer_without_invoices_removes_customer_and_user(): void
    {
        $customer = $this->customer('Andi Wijaya', '6281234567890');
        $userId = $customer->user->id;

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->call('askDelete', $customer->id)
            ->assertSet('confirmDeleteId', $customer->id)
            ->call('delete')
            ->assertSet('confirmDeleteId', null)
            ->assertSet('notice', 'Akun pelanggan dihapus.');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_delete_customer_with_invoices_is_rejected(): void
    {
        $customer = $this->customer('Andi Wijaya', '6281234567890');
        $userId = $customer->user->id;

        Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-TEST-001',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 200000,
            'due_date' => now()->addDays(5),
            'status' => 'unpaid',
            'published_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(PelangganIndex::class)
            ->call('askDelete', $customer->id)
            ->call('delete')
            ->assertSet('confirmDeleteId', null)
            ->assertSet('error', 'Pelanggan masih punya 1 tagihan, tidak bisa dihapus. Set status Berhenti (stopped) untuk menghentikan layanan.');

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('users', ['id' => $userId]);
    }
}
