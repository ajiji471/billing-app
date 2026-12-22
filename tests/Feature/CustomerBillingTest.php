<?php

namespace Tests\Feature;

use App\Livewire\AdminLogin;
use App\Livewire\BayarTagihan;
use App\Livewire\TagihanSaya;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerBillingTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(string $phone = '6281234567890', string $status = 'active'): Customer
    {
        $user = User::factory()->create([
            'phone' => $phone,
            'role' => 'customer',
            'password' => 'rahasia123',
            'phone_verified_at' => now(),
        ]);

        $package = Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000]);

        $customer = Customer::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'phone' => $phone,
            'address' => 'Jl. Test No. 1',
            'status' => $status,
            'installed_at' => now(),
            'start_date' => now()->startOfMonth(),
        ]);

        return $customer;
    }

    private function makeInvoice(Customer $customer, string $status = 'unpaid', int $amount = 150000): Invoice
    {
        return Invoice::create([
            'customer_id' => $customer->id,
            'number' => 'INV-2026-12-'.random_int(100, 999),
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => $amount,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : null,
            'published_at' => now(),
        ]);
    }

    private function seedBillingSettings(): void
    {
        Setting::updateOrCreate(['key' => 'midtrans_fee'], ['value' => '5500']);
        Setting::updateOrCreate(['key' => 'bank_name'], ['value' => 'Bank BCA']);
        Setting::updateOrCreate(['key' => 'bank_account_no'], ['value' => '1234567890']);
        Setting::updateOrCreate(['key' => 'bank_account_holder'], ['value' => 'Arie Net']);
    }

    public function test_guest_di_billing_my_diarahkan_ke_login(): void
    {
        $this->get(route('billing.my'))->assertRedirect(route('login'));
    }

    public function test_admin_tidak_bisa_mengakses_billing_my(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '6281288888888']);

        $this->actingAs($admin)->get(route('billing.my'))->assertForbidden();
    }

    public function test_login_pelanggan_password_benar_redirect_ke_billing_my(): void
    {
        $customer = $this->makeCustomer();

        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer')
            ->assertRedirect(route('billing.my'));

        $this->assertAuthenticatedAs($customer->user);
    }

    public function test_login_pelanggan_password_salah_ditolak(): void
    {
        $this->makeCustomer();

        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '081234567890')
            ->set('password', 'salah123')
            ->call('loginAsCustomer')
            ->assertHasErrors(['password']);
    }

    public function test_login_pelanggan_nomor_tidak_terdaftar_ditolak(): void
    {
        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '082199999999')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer')
            ->assertHasErrors(['password']);
    }

    public function test_login_pelanggan_akun_belum_aktif_ditolak(): void
    {
        $this->makeCustomer('6281234567890', 'pending');

        Livewire::test(AdminLogin::class)
            ->set('mode', 'customer')
            ->set('phone', '081234567890')
            ->set('password', 'rahasia123')
            ->call('loginAsCustomer')
            ->assertHasErrors(['phone']);
    }

    public function test_tagihan_saya_hanya_menampilkan_invoice_milik_sendiri(): void
    {
        $mine = $this->makeCustomer();
        $theirs = $this->makeCustomer('6281999999999');
        $myInvoice = $this->makeInvoice($mine);
        $theirInvoice = $this->makeInvoice($theirs);

        Livewire::actingAs($mine->user)
            ->test(TagihanSaya::class)
            ->assertSee($myInvoice->number)
            ->assertDontSee($theirInvoice->number);
    }

    public function test_halaman_bayar_menampilkan_tagihan_fee_dan_total(): void
    {
        $this->seedBillingSettings();
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->assertSee($invoice->number)
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 5.500')
            ->assertSee('Rp 155.500');
    }

    public function test_tagihan_milik_pelanggan_lain_ditolak(): void
    {
        $owner = $this->makeCustomer();
        $intruder = $this->makeCustomer('6281999999999');
        $invoice = $this->makeInvoice($owner);

        $this->actingAs($intruder->user)
            ->get(route('invoices.pay', $invoice))
            ->assertForbidden();
    }

    public function test_invoice_lunas_tanpa_tombol_bayar(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer, 'paid');

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertDontSee('Bayar sekarang');
    }

    public function test_submit_manual_transfer_membuat_pending_verification(): void
    {
        $this->seedBillingSettings();
        Storage::fake('local');

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->set('method', 'transfer')
            ->set('proof', UploadedFile::fake()->image('bukti.jpg'))
            ->call('submitManual')
            ->assertRedirect(route('billing.my'));

        $payment = Payment::where('invoice_id', $invoice->id)->where('method', 'transfer')->first();
        $this->assertNotNull($payment);
        $this->assertSame('pending_verification', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertSame('pending_verification', $invoice->fresh()->status);
    }

    public function test_submit_manual_menolak_file_bukan_bukti(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->set('method', 'transfer')
            ->set('proof', UploadedFile::fake()->create('nakal.exe', 10))
            ->call('submitManual')
            ->assertHasErrors(['proof']);
    }

    public function test_submit_manual_menolak_file_lebih_dari_2mb(): void
    {
        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->set('method', 'transfer')
            ->set('proof', UploadedFile::fake()->create('struk.pdf', 2500))
            ->call('submitManual')
            ->assertHasErrors(['proof']);
    }

    public function test_finish_redirect_snap_menyegarkan_status_dan_kembali_ke_tagihan_saya(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($customer->user)
            ->get(route('invoices.pay', $invoice).'?order_id='.$payment->midtrans_order_id.'&status_code=200&transaction_status=settlement')
            ->assertRedirect(route('rating.create', $invoice));

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_tombol_segarkan_status_menjadikan_tagihan_lunas(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee('Segarkan status')
            ->call('refreshStatus')
            ->assertRedirect(route('rating.create', $invoice));

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_tagihan_saya_tidak_memanggil_midtrans_saat_render(): void
    {
        Http::fake();

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee($invoice->number);

        Http::assertNothingSent();
    }

    public function test_tagihan_saya_dipaginasi_sepuluh_per_halaman(): void
    {
        $customer = $this->makeCustomer();

        foreach (range(1, 11) as $i) {
            $this->makeInvoice($customer);
        }

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertViewHas('invoices', fn ($invoices) => $invoices->count() === 10);
    }

    public function test_segarkan_status_tidak_menyentuh_payment_failed(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'failed',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->call('refreshStatus');

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_finish_redirect_snap_gagal_cek_status_merah_sekan_tidak_crash(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response('server error', 500),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($customer->user)
            ->get(route('invoices.pay', $invoice).'?order_id='.$payment->midtrans_order_id.'&status_code=200&transaction_status=settlement')
            ->assertRedirect(route('billing.my'));

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'midtrans_status_check_failed',
            'target_type' => $invoice->getMorphClass(),
            'target_id' => $invoice->id,
        ]);
    }

    public function test_pelanggan_overdue_boleh_buka_halaman_bayar(): void
    {
        $customer = $this->makeCustomer(status: 'overdue');
        $invoice = $this->makeInvoice($customer);

        $this->actingAs($customer->user)
            ->get(route('invoices.pay', $invoice))
            ->assertOk();
    }

    public function test_pelanggan_stopped_tidak_bisa_buka_halaman_bayar(): void
    {
        $customer = $this->makeCustomer(status: 'stopped');
        $invoice = $this->makeInvoice($customer);

        $this->actingAs($customer->user)
            ->get(route('invoices.pay', $invoice))
            ->assertForbidden();
    }

    public function test_pelanggan_overdue_melihat_tagihan_di_tagihan_saya(): void
    {
        $customer = $this->makeCustomer(status: 'overdue');
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(TagihanSaya::class)
            ->assertSee($invoice->number);
    }

    public function test_start_midtrans_membuat_payment_pending_dan_snap(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test-abc123',
                'token' => 'token-abc123',
            ], 201),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->set('method', 'midtrans')
            ->call('startMidtrans')
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/test-abc123');

        $payment = Payment::where('invoice_id', $invoice->id)->where('method', 'midtrans')->first();
        $this->assertNotNull($payment);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(5500, $payment->fee);
        $this->assertSame('MT-'.$invoice->number.'-'.$payment->id, $payment->midtrans_order_id);

        Http::assertSent(function ($request) use ($invoice) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['finish_redirect_url'] === route('invoices.pay', $invoice);
        });
    }

    public function test_cek_status_mengubah_transaksi_menjadi_sukses(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'capture',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->call('cekStatus');

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_start_midtrans_gagal_membuat_payment_failed_bukan_orphan(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response('server error', 500),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->set('method', 'midtrans')
            ->call('startMidtrans')
            ->assertSee('Tidak dapat menghubungi Midtrans');

        $payment = Payment::where('invoice_id', $invoice->id)->where('method', 'midtrans')->first();
        $this->assertNotNull($payment);
        $this->assertSame('failed', $payment->status);
        $this->assertSame(1, ActivityLog::where('action', 'payment_failed')->count());
    }

    public function test_cek_status_saat_transaksi_tidak_ditemukan_midtrans_menampilkan_pesan(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->call('cekStatus')
            ->assertSee('tidak ditemukan');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_poll_status_mengubah_payment_saat_midtrans_settlement(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->call('pollStatus');

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_poll_status_saat_masih_pending_tidak_mengubah_status(): void
    {
        $this->seedBillingSettings();
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'pending',
                'status_code' => '200',
                'gross_amount' => '155500.00',
            ], 200),
        ]);

        $customer = $this->makeCustomer();
        $invoice = $this->makeInvoice($customer);
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'midtrans',
            'amount' => 150000,
            'fee' => 5500,
            'midtrans_order_id' => 'MT-'.$invoice->number.'-1',
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        Livewire::actingAs($customer->user)
            ->test(BayarTagihan::class, ['invoice' => $invoice])
            ->call('pollStatus');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }
}
