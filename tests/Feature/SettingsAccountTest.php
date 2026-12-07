<?php

namespace Tests\Feature;

use App\Livewire\AdminLogin;
use App\Livewire\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsAccountTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $phone = '6281288888888', string $password = 'rahasia-admin'): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'phone' => $phone,
            'password' => $password,
        ]);
    }

    public function test_profil_admin_terisi_saat_mount(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->assertSet('name', $admin->name)
            ->assertSet('phone', '6281288888888');
    }

    public function test_save_profil_mengubah_nama_dan_menormalisasi_no_hp(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('name', 'Admin Baru')
            ->set('phone', '081234567890')
            ->call('saveProfile')
            ->assertHasNoErrors(['name', 'phone']);

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('6281234567890', $admin->phone);
    }

    public function test_save_profil_no_hp_duplikat_ditolak(): void
    {
        $this->makeAdmin('6281288888888');
        $other = User::factory()->create(['role' => 'admin', 'phone' => '6281234567890', 'password' => 'rahasia-other']);

        Livewire::actingAs($other)
            ->test(Settings::class)
            ->set('name', 'Admin Lain')
            ->set('phone', '081288888888')
            ->call('saveProfile')
            ->assertHasErrors(['phone']);

        $this->assertSame('6281234567890', $other->fresh()->phone);
    }

    public function test_save_profil_format_no_hp_salah_ditolak(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('phone', '12345')
            ->call('saveProfile')
            ->assertHasErrors(['phone']);
    }

    public function test_ganti_password_password_lama_salah_ditolak(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('currentPassword', 'salah-admin')
            ->set('newPassword', 'rahasia-baru123')
            ->set('newPasswordConfirmation', 'rahasia-baru123')
            ->call('changePassword')
            ->assertHasErrors(['currentPassword']);

        $this->assertTrue(Hash::check('rahasia-admin', $admin->fresh()->password));
    }

    public function test_ganti_password_konfirmasi_tidak_cocok_ditolak(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('currentPassword', 'rahasia-admin')
            ->set('newPassword', 'rahasia-baru123')
            ->set('newPasswordConfirmation', 'rahasia-baru999')
            ->call('changePassword')
            ->assertHasErrors(['newPassword']);
    }

    public function test_ganti_password_kurang_dari_8_karakter_ditolak(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('currentPassword', 'rahasia-admin')
            ->set('newPassword', '123')
            ->set('newPasswordConfirmation', '123')
            ->call('changePassword')
            ->assertHasErrors(['newPassword']);
    }

    public function test_ganti_password_berhasil_dan_login_ulang_pakai_password_baru(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('currentPassword', 'rahasia-admin')
            ->set('newPassword', 'rahasia-baru123')
            ->set('newPasswordConfirmation', 'rahasia-baru123')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertSet('newPassword', '');

        $this->assertTrue(Hash::check('rahasia-baru123', $admin->fresh()->password));

        Livewire::test(AdminLogin::class)
            ->set('mode', 'owner')
            ->set('phone', '081288888888')
            ->set('password', 'rahasia-baru123')
            ->call('loginWithPassword');

        $this->assertAuthenticatedAs($admin->fresh());
    }
}
