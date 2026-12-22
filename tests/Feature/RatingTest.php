<?php

namespace Tests\Feature;

use App\Livewire\BeriPenilaian;
use App\Livewire\TagihanSaya;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RatingTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(string $phone = '6281234567890'): Customer
    {
        $user = User::factory()->create([
            'phone' => $phone,
            'role' => 'customer',
            'password' => 'rahasia123',
        ]);

        $package = Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000]);

        return Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => $phone,
            'address' => 'Jl. Test',
            'status' => 'active',
            'start_date' => now()->startOfMonth(),
        ]);
    }

    private function makeInvoice(Customer $customer, string $status = 'paid'): Invoice
    {
        return Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-2026-12-'.random_int(100, 999),
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 150000,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : null,
            'published_at' => now(),
        ]);
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        $this->get(route('rating.create', $invoice))->assertRedirect(route('login'));
    }

    public function test_customer_menilai_tagihan_lunas_miliknya(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BeriPenilaian::class, ['invoice' => $invoice])
            ->set('score', '5')
            ->set('comment', 'Lancar terus')
            ->call('submit')
            ->assertRedirect(route('billing.my'));

        $this->assertDatabaseHas('ratings', [
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'score' => 5,
            'comment' => 'Lancar terus',
        ]);
    }

    public function test_tagihan_belum_lunas_tidak_bisa_dinilai(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer, 'unpaid');

        $this->actingAs($customer->user)
            ->get(route('rating.create', $invoice))
            ->assertNotFound();
    }

    public function test_tagihan_milik_customer_lain_ditolak(): void
    {
        $owner = $this->makeCustomer();
        $intruder = $this->makeCustomer('6281999999999');
        $invoice = $this->makeInvoice($owner);

        $this->actingAs($intruder->user)
            ->get(route('rating.create', $invoice))
            ->assertForbidden();
    }

    public function test_menilai_dua_kali_tidak_menambah_baris(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        Rating::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'score' => 4]);

        Livewire::actingAs($customer->user)
            ->test(BeriPenilaian::class, ['invoice' => $invoice])
            ->assertRedirect(route('billing.my'));

        $this->assertSame(1, Rating::where('invoice_id', $invoice->id)->count());
    }

    public function test_skor_wajib_dan_dalam_rentang(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BeriPenilaian::class, ['invoice' => $invoice])
            ->call('submit')
            ->assertHasErrors(['score']);

        Livewire::actingAs($customer->user)
            ->test(BeriPenilaian::class, ['invoice' => $invoice])
            ->set('score', '6')
            ->call('submit')
            ->assertHasErrors(['score']);

        $this->assertSame(0, Rating::count());
    }

    public function test_tagihan_saya_menampilkan_tombol_penilaian_untuk_lunas_belum_dinilai(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee('Beri penilaian')
            ->assertSee(route('rating.create', $invoice));

        Rating::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'score' => 4]);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee('Sudah dinilai (4/5)')
            ->assertDontSee(route('rating.create', $invoice));
    }

    public function test_summary_menghitung_bulan_ini_dan_keseluruhan(): void
    {
        $customer = $this->makeCustomer();

        foreach (range(1, 3) as $i) {
            $invoice = $this->makeInvoice($customer);
            $rating = Rating::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'score' => 4]);
            $rating->forceFill(['created_at' => now()->subMonth()])->save();
        }

        $invoice = $this->makeInvoice($customer);
        Rating::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'score' => 5]);
        $invoice = $this->makeInvoice($customer);
        Rating::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'score' => 3]);

        $summary = Rating::summary();

        $this->assertSame(4.0, $summary['this_month_avg']);
        $this->assertSame(2, $summary['this_month_count']);
        $this->assertSame(4.0, $summary['overall_avg']);
        $this->assertSame(5, $summary['overall_count']);
    }

    public function test_summary_kosong_mengembalikan_null(): void
    {
        $this->assertSame([
            'this_month_avg' => null,
            'this_month_count' => 0,
            'overall_avg' => null,
            'overall_count' => 0,
        ], Rating::summary());
    }

    public function test_bintang_rating_lima_berjejer_dengan_isian_setengah(): void
    {
        $html = $this->blade('<x-rating-stars :score="4.5" />');

        $html->assertSee('width: 50%', false);
        $html->assertSee('4,5 dari 5 bintang', false);
    }
}
