<?php

namespace Tests\Feature;

use App\Livewire\Settings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_bisa_melihat_halaman_pengaturan(): void
    {
        $this->actingAs($this->admin())->get(route('settings.index'))->assertOk();
    }

    public function test_guest_customer_dilarang_akses_pengaturan(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('settings.index'))->assertForbidden();
    }

    public function test_simpan_mengupdate_setting_dan_memvalidasi_jam(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Settings::class)
            ->set('template', 'Tagihan {no_invoice} sebesar Rp{nominal}')
            ->set('sendTime', '09:30')
            ->set('remindersEnabled', true)
            ->call('save');

        $this->assertSame('Tagihan {no_invoice} sebesar Rp{nominal}', Setting::get('wa_template_tagihan'));
        $this->assertSame('09:30', Setting::get('wa_send_time'));
        $this->assertSame('1', Setting::get('wa_reminders_enabled'));
    }

    public function test_simpan_tolak_jam_kirim_tidak_valid(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Settings::class)
            ->set('sendTime', '25:99')
            ->call('save')
            ->assertHasErrors('sendTime');
    }

    public function test_simpan_bisa_nontif_pengingat(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Settings::class)
            ->set('remindersEnabled', false)
            ->call('save');

        $this->assertSame('0', Setting::get('wa_reminders_enabled'));
    }
}
