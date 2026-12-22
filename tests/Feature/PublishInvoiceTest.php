<?php

namespace Tests\Feature;

use App\Livewire\Settings;
use App\Livewire\TagihanIndex;
use App\Livewire\TagihanSaya;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PublishInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'phone' => '6281288888888']);
    }

    private function makeCustomer(): Customer
    {
        $user = User::factory()->create(['role' => 'customer', 'phone' => '6281234567890', 'password' => 'rahasia123']);
        $package = Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000]);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => '6281234567890',
            'address' => 'Jl. Test',
            'status' => 'active',
            'start_date' => now()->startOfMonth(),
        ]);
    }

    private function makeInvoice(Customer $customer, ?Carbon $publishedAt = null, ?string $number = null): Invoice
    {
        return Invoice::create([
            'customer_id' => $customer->id,
            'number' => $number ?? 'INV-PUB-'.random_int(1000, 9999),
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 150000,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => 'unpaid',
            'published_at' => $publishedAt,
        ]);
    }

    public function test_tagihan_belum_terbit_tidak_tampil_di_tagihan_saya(): void
    {
        $customer = $this->makeCustomer();
        $published = $this->makeInvoice($customer, now(), 'INV-TERBIT');
        $draft = $this->makeInvoice($customer, null, 'INV-DRAFT');

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee($published->number)
            ->assertDontSee($draft->number);
    }

    public function test_halaman_bayar_tagihan_belum_terbit_404(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer, null);

        $this->actingAs($customer->user)
            ->get(route('invoices.pay', $invoice))
            ->assertNotFound();
    }

    public function test_kirim_sekarang_menerbitkan_semua_tagihan_belum_terbit(): void
    {
        $admin = $this->admin();
        $customer = $this->makeCustomer();
        $draftA = $this->makeInvoice($customer, null, 'INV-A');
        $draftB = $this->makeInvoice($customer, null, 'INV-B');
        $already = $this->makeInvoice($customer, now()->subDay(), 'INV-C');

        Livewire::actingAs($admin)
            ->test(TagihanIndex::class)
            ->assertSee('Kirim sekarang (2)')
            ->call('publishNow')
            ->assertSee('2 tagihan diterbitkan.');

        $this->assertNotNull($draftA->fresh()->published_at);
        $this->assertNotNull($draftB->fresh()->published_at);
        $this->assertTrue($already->fresh()->published_at->lt($draftA->fresh()->published_at));
        $this->assertSame(2, ActivityLog::where('action', 'invoice_published')->count());
    }

    public function test_command_mode_manual_tidak_menerbitkan(): void
    {
        Setting::updateOrCreate(['key' => 'invoice_publish_mode'], ['value' => 'manual']);
        $invoice = $this->makeInvoice($this->makeCustomer(), null);

        $this->artisan('invoices:publish-due')->assertSuccessful();

        $this->assertNull($invoice->fresh()->published_at);
    }

    public function test_command_terjadwal_belum_tanggal_terbit_tidak_menerbitkan(): void
    {
        Setting::updateOrCreate(['key' => 'invoice_publish_mode'], ['value' => 'terjadwal']);
        Setting::updateOrCreate(['key' => 'invoice_publish_day'], ['value' => '15']);
        $invoice = $this->makeInvoice($this->makeCustomer(), null);

        $this->travelTo(Carbon::create(2026, 12, 14, 10, 0, 0, 'Asia/Jakarta'));

        $this->artisan('invoices:publish-due')->assertSuccessful();

        $this->assertNull($invoice->fresh()->published_at);
    }

    public function test_command_terjadwal_tanggal_tercapai_menerbitkan_semua(): void
    {
        Setting::updateOrCreate(['key' => 'invoice_publish_mode'], ['value' => 'terjadwal']);
        Setting::updateOrCreate(['key' => 'invoice_publish_day'], ['value' => '15']);
        $customer = $this->makeCustomer();
        $a = $this->makeInvoice($customer, null, 'INV-A');
        $b = $this->makeInvoice($customer, null, 'INV-B');

        $this->travelTo(Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

        $this->artisan('invoices:publish-due')->assertSuccessful();

        $this->assertNotNull($a->fresh()->published_at);
        $this->assertNotNull($b->fresh()->published_at);
    }

    public function test_pengaturan_publikasi_tersimpan_dan_terbaca_ulang(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->set('publishMode', 'terjadwal')
            ->set('publishDay', 15)
            ->set('publishTime', '09:30')
            ->call('savePublication')
            ->assertHasNoErrors()
            ->assertSee('Pengaturan publikasi tagihan disimpan.');

        $this->assertSame('terjadwal', Setting::get('invoice_publish_mode'));
        $this->assertSame('15', Setting::get('invoice_publish_day'));
        $this->assertSame('09:30', Setting::get('invoice_publish_time'));

        Livewire::actingAs($admin)
            ->test(Settings::class)
            ->assertSet('publishMode', 'terjadwal')
            ->assertSet('publishDay', 15)
            ->assertSet('publishTime', '09:30');
    }

    public function test_pengaturan_menolak_tanggal_di_luar_1_sampai_28(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Settings::class)
            ->set('publishMode', 'terjadwal')
            ->set('publishDay', 29)
            ->call('savePublication')
            ->assertHasErrors(['publishDay']);

        $this->assertNull(Setting::get('invoice_publish_mode'));
    }

    public function test_tagihan_baru_tanpa_published_at_dianggap_belum_terbit(): void
    {
        $invoice = $this->makeInvoice($this->makeCustomer(), null);

        $this->assertFalse($invoice->fresh()->isPublished());
        $this->assertSame(0, Invoice::published()->count());
    }
}
