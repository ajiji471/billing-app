<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function makePackage(string $name = 'Home 20 Mbps', int $price = 200000, bool $active = true): Package
    {
        return Package::create([
            'name' => $name,
            'speed' => '20 Mbps',
            'price' => $price,
            'is_active' => $active,
        ]);
    }

    private function makeCustomer(Package $package, string $status = 'active'): Customer
    {
        $phone = '62812'.str_pad((string) ++$this->sequence, 8, '0', STR_PAD_LEFT);

        $user = User::factory()->create([
            'name' => 'Pelanggan '.$this->sequence,
            'phone' => $phone,
            'role' => 'customer',
        ]);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => $phone,
            'address' => 'Jl. Test',
            'status' => $status,
            'start_date' => now()->startOfMonth(),
        ]);
    }

    private function makeRating(Customer $customer, int $score, ?Carbon $createdAt = null): Rating
    {
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-LAND-'.(++$this->sequence),
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 200000,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => 'paid',
            'paid_at' => now(),
            'published_at' => now(),
        ]);

        $rating = Rating::create([
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'score' => $score,
        ]);

        if ($createdAt) {
            $rating->forceFill(['created_at' => $createdAt])->save();
        }

        return $rating;
    }

    public function test_guest_melihat_landing_page(): void
    {
        $package = $this->makePackage();
        $this->makeCustomer($package);

        $this->get('/')
            ->assertOk()
            ->assertSee('Langganan sekarang')
            ->assertSee('Home 20 Mbps')
            ->assertSee('1 pelanggan')
            ->assertSee('Jumlah pelanggan aktif')
            ->assertSee('Penilaian bulan ini')
            ->assertSee('Penilaian selama ini')
            ->assertSee('Belum ada penilaian')
            ->assertDontSee('0,0')
            ->assertDontSee('Penilaian dikirim pelanggan setelah tagihannya lunas.');
    }

    public function test_paket_aktif_tampil_dan_paket_nonaktif_tidak(): void
    {
        $this->makePackage('Home 20 Mbps', 200000, true);
        $this->makePackage('Promo Lama', 50000, false);

        $this->get('/')
            ->assertOk()
            ->assertSee('Home 20 Mbps')
            ->assertSee('Rp 200.000')
            ->assertSee('Mulai Rp 200.000/bulan')
            ->assertDontSee('Promo Lama');
    }

    public function test_jumlah_pelanggan_hanya_status_active(): void
    {
        $package = $this->makePackage();

        $this->makeCustomer($package, 'active');
        $this->makeCustomer($package, 'active');
        $this->makeCustomer($package, 'overdue');
        $this->makeCustomer($package, 'pending');
        $this->makeCustomer($package, 'stopped');
        $this->makeCustomer($package, 'rejected');

        $this->get('/')
            ->assertOk()
            ->assertSee('2 pelanggan')
            ->assertDontSee('6 pelanggan');
    }

    public function test_rating_terisi_menampilkan_rata_rata_bulan_ini_dan_keseluruhan(): void
    {
        $package = $this->makePackage();
        $customer = $this->makeCustomer($package);

        $this->makeRating($customer, 5);
        $this->makeRating($customer, 4);
        $this->makeRating($customer, 3, now()->subMonth());

        $this->get('/')
            ->assertOk()
            ->assertSee('4,5')
            ->assertSee('dari 2 ulasan bulan ini')
            ->assertSee('4,0')
            ->assertSee('dari 3 ulasan')
            ->assertDontSee('Belum ada penilaian');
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
