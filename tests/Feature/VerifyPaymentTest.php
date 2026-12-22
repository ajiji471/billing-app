<?php

namespace Tests\Feature;

use App\Livewire\VerifyPayments;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VerifyPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function queue(User $customer, string $status = 'pending_verification'): Payment
    {
        $customerRow = Customer::create([
            'user_id' => $customer->id,
            'package_id' => Package::create(['name' => 'Home 20 Mbps', 'speed' => '20 Mbps', 'price' => 150000])->id,
            'phone' => '6281234567890',
            'address' => 'Jl. Test No. 1',
            'status' => 'active',
            'start_date' => now()->startOfMonth(),
        ]);
        $invoice = Invoice::create([
            'customer_id' => $customerRow->id,
            'number' => 'INV-VERIF-001',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'amount' => 150000,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => $status === 'pending_verification' ? 'pending_verification' : 'unpaid',
            'published_at' => now(),
        ]);

        return Payment::create([
            'invoice_id' => $invoice->id,
            'method' => 'transfer',
            'amount' => 150000,
            'fee' => 0,
            'proof_path' => 'proofs/bukti.jpg',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    public function test_admin_melihat_antrean_hanya_pending_verification(): void
    {
        $paid = $this->queue($this->customer(), 'success');
        $paid->invoice->update(['number' => 'INV-LUNAS-001']);

        $pending = $this->queue($this->customer());
        $pending->invoice->update(['number' => 'INV-MENUNGGU-001']);

        Livewire::actingAs($this->admin())
            ->test(VerifyPayments::class)
            ->assertSee('INV-MENUNGGU-001')
            ->assertDontSee('INV-LUNAS-001');
    }

    public function test_setujui_membuat_sukses_dan_invoice_paid(): void
    {
        $admin = $this->admin();
        $payment = $this->queue($this->customer());

        Livewire::actingAs($admin)
            ->test(VerifyPayments::class)
            ->call('approve', $payment->id);

        $payment->refresh();
        $this->assertSame('success', $payment->status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
        $this->assertNotNull($payment->invoice->fresh()->paid_at);
        $this->assertSame(1, ActivityLog::where('action', 'payment_verified')->count());
    }

    public function test_setujui_dua_kali_idempoten(): void
    {
        $admin = $this->admin();
        $payment = $this->queue($this->customer());

        Livewire::actingAs($admin)->test(VerifyPayments::class)->call('approve', $payment->id);
        Livewire::actingAs($admin)->test(VerifyPayments::class)->call('approve', $payment->id);

        $this->assertSame(1, ActivityLog::where('action', 'payment_verified')->count());
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_tolak_dengan_alasan_kembali_unpaid(): void
    {
        $admin = $this->admin();
        $payment = $this->queue($this->customer());

        Livewire::actingAs($admin)
            ->test(VerifyPayments::class)
            ->set("rejecting.{$payment->id}", true)
            ->set("rejectReasons.{$payment->id}", 'Bukti tidak terbaca')
            ->call('reject', $payment->id);

        $payment->refresh();
        $this->assertSame('failed', $payment->status);
        $this->assertSame('Bukti tidak terbaca', $payment->reject_reason);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertSame('unpaid', $payment->invoice->fresh()->status);
        $this->assertNull($payment->invoice->fresh()->paid_at);
        $this->assertSame(1, ActivityLog::where('action', 'payment_rejected')->count());
    }

    public function test_tolak_wajib_alasan(): void
    {
        $payment = $this->queue($this->customer());

        Livewire::actingAs($this->admin())
            ->test(VerifyPayments::class)
            ->set("rejecting.{$payment->id}", true)
            ->call('reject', $payment->id)
            ->assertHasErrors("rejectReasons.{$payment->id}");

        $this->assertSame('pending_verification', $payment->fresh()->status);
    }

    public function test_payment_bukan_pending_verification_tidak_diproses(): void
    {
        $payment = $this->queue($this->customer(), 'success');

        Livewire::actingAs($this->admin())
            ->test(VerifyPayments::class)
            ->call('approve', $payment->id)
            ->call('reject', $payment->id);

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_setujui_diblokir_saat_invoice_sudah_paid(): void
    {
        $admin = $this->admin();
        $payment = $this->queue($this->customer());
        $payment->invoice->update(['status' => 'paid', 'paid_at' => now()]);

        Livewire::actingAs($admin)
            ->test(VerifyPayments::class)
            ->call('approve', $payment->id)
            ->assertHasErrors('error');

        $this->assertSame('pending_verification', $payment->fresh()->status);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
    }

    public function test_tolak_tidak_mengubah_invoice_yang_sudah_paid(): void
    {
        $admin = $this->admin();
        $payment = $this->queue($this->customer(), 'pending_verification');
        $payment->invoice->update(['status' => 'paid', 'paid_at' => now()]);

        Livewire::actingAs($admin)
            ->test(VerifyPayments::class)
            ->set("rejecting.{$payment->id}", true)
            ->set("rejectReasons.{$payment->id}", 'Duplikat pembayaran')
            ->call('reject', $payment->id);

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('paid', $payment->invoice->fresh()->status);
    }

    public function test_route_bukti_terproteksi_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('proofs/bukti.jpg', 'gambar-palsu');
        $payment = $this->queue($this->customer());

        $this->get(route('verify.proof', $payment))->assertRedirect(route('login'));

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('verify.proof', $payment))->assertOk();

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('verify.proof', $payment))->assertForbidden();
    }

    public function test_route_bukti_404_tanpa_file(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $payment = Payment::create([
            'invoice_id' => $this->queue($this->customer())->invoice_id,
            'method' => 'transfer',
            'amount' => 150000,
            'status' => 'pending_verification',
        ]);

        $this->actingAs($admin)->get(route('verify.proof', $payment))->assertNotFound();
    }

    public function test_guest_customer_dilarang_di_verifikasi(): void
    {
        $this->get(route('verify.index'))->assertRedirect(route('login'));

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('verify.index'))->assertForbidden();
    }

    public function test_buka_bukti_munculkan_popup_tanpa_pindah_url(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('proofs/bukti.jpg', 'gambar-palsu');
        $payment = $this->queue($this->customer());

        Livewire::actingAs($this->admin())
            ->test(VerifyPayments::class)
            ->call('openPreview', $payment->id)
            ->assertSet('previewId', $payment->id)
            ->assertSee('Bukti transfer')
            ->assertSee(route('verify.proof', $payment));
    }

    public function test_tutup_popup_mengosongkan_preview(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('proofs/bukti.jpg', 'gambar-palsu');
        $payment = $this->queue($this->customer());

        Livewire::actingAs($this->admin())
            ->test(VerifyPayments::class, ['previewId' => $payment->id])
            ->call('closePreview')
            ->assertSet('previewId', null)
            ->assertDontSee('Bukti transfer');
    }
}
