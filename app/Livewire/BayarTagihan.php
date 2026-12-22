<?php

namespace App\Livewire;

use App\Exceptions\MidtransApiException;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Billing\PaymentService;
use App\Services\Midtrans\MidtransService;
use Illuminate\Http\Request;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.customer')]
class BayarTagihan extends Component
{
    use WithFileUploads;

    public ?Invoice $invoice = null;

    public string $method = 'midtrans';

    #[Validate(['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'])]
    public $proof = null;

    public function mount(Invoice $invoice, Request $request, MidtransService $midtrans, PaymentService $service): void
    {
        abort_unless(
            $invoice->customer->user_id === auth()->id() && in_array($invoice->customer->status, ['active', 'overdue'], true),
            403,
        );
        abort_unless($invoice->isPublished(), 404);

        $this->invoice = $invoice;

        // Kembali dari Snap (finish_redirect_url): query tak bisa dipercaya,
        // tanya status resmi ke Midtrans sebelum menganggap pembayaran sukses.
        $orderId = (string) $request->query('order_id', '');
        $transactionStatus = (string) $request->query('transaction_status', '');
        if ($orderId && $transactionStatus) {
            $payment = $invoice->payments()->where('midtrans_order_id', $orderId)->first();
            if ($payment && $payment->status === 'pending') {
                try {
                    $status = $midtrans->getStatus($orderId);
                    $service->handleStatus($payment, (string) ($status['transaction_status'] ?? ''), json_encode($status));
                } catch (\Throwable $e) {
                    ActivityLog::create([
                        'actor' => 'system',
                        'action' => 'midtrans_status_check_failed',
                        'target_type' => $invoice->getMorphClass(),
                        'target_id' => $invoice->id,
                        'meta' => ['error' => $e->getMessage(), 'order_id' => $orderId],
                        'created_at' => now(),
                    ]);
                    session()->flash('status', 'Gagal memeriksa status pembayaran. Gunakan tombol "Cek status pembayaran".');
                }
            }

            $invoice->refresh();

            if ($invoice->status === 'paid' && ! $invoice->rating()->exists()) {
                $this->redirect(route('rating.create', $invoice));

                return;
            }

            $this->redirect(route('billing.my'));
        }
    }

    public function startMidtrans(PaymentService $service): void
    {
        if (! $this->invoice) {
            return;
        }

        try {
            $snap = $service->startMidtrans($this->invoice, route('invoices.pay', $this->invoice));
        } catch (\Throwable $e) {
            session()->flash('status', 'Tidak dapat menghubungi Midtrans. Coba lagi nanti.');

            return;
        }

        $this->redirect($snap['redirect_url']);
    }

    public function cekStatus(PaymentService $service, MidtransService $midtrans): void
    {
        $this->refreshStatus($service, $midtrans, true);
    }

    public function pollStatus(PaymentService $service, MidtransService $midtrans): void
    {
        $this->refreshStatus($service, $midtrans, false);
    }

    private function refreshStatus(PaymentService $service, MidtransService $midtrans, bool $flash): void
    {
        $payment = $this->activeMidtransPayment();

        if (! $payment) {
            if ($flash) {
                session()->flash('status', 'Belum ada transaksi Midtrans untuk tagihan ini.');
            }

            return;
        }

        try {
            $status = $midtrans->getStatus($payment->midtrans_order_id);
            $before = $payment->fresh()->status;
            $service->handleStatus($payment, (string) ($status['transaction_status'] ?? ''), json_encode($status));
            $after = $payment->fresh()->status;

            if ($after === 'success' && $this->invoice->fresh()->status === 'paid' && ! $this->invoice->rating()->exists()) {
                $this->redirect(route('rating.create', $this->invoice));

                return;
            }

            if ($flash || $before !== $after) {
                $message = $before === $after
                    ? 'Status transaksi belum berubah. Coba lagi nanti.'
                    : ($after === 'success' ? 'Pembayaran berhasil. Tagihan sudah Lunas.' : 'Status transaksi diperbarui.');

                session()->flash('status', $message);
            }
        } catch (MidtransApiException $e) {
            if ($flash) {
                session()->flash('status', $e->getMessage().' Mulai pembayaran baru.');
            }
        } catch (\Throwable $e) {
            if ($flash) {
                session()->flash('status', 'Gagal memeriksa status pembayaran. Coba lagi nanti.');
                ActivityLog::create([
                    'actor' => 'system',
                    'action' => 'midtrans_status_check_failed',
                    'target_type' => $this->invoice->getMorphClass(),
                    'target_id' => $this->invoice->id,
                    'meta' => ['error' => $e->getMessage(), 'order_id' => $payment->midtrans_order_id],
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function submitManual(PaymentService $service): void
    {
        if (! $this->invoice) {
            return;
        }

        $this->validate();
        $path = $this->proof->store('proofs', 'local');
        $service->submitManual($this->invoice, $path);

        session()->flash('status', 'Bukti terkirim. Pembayaran menunggu verifikasi admin.');
        $this->redirect(route('billing.my'));
    }

    public function render()
    {
        return view('livewire.bayar-tagihan', [
            'fee' => (int) Setting::get('midtrans_fee', '0'),
            'bank' => [
                'name' => Setting::get('bank_name'),
                'account_no' => Setting::get('bank_account_no'),
                'holder' => Setting::get('bank_account_holder'),
            ],
            'payment' => $this->activeMidtransPayment(),
            'status' => session('status'),
        ]);
    }

    private function activeMidtransPayment(): ?Payment
    {
        return $this->invoice
            ? $this->invoice->payments()->where('method', 'midtrans')->where('status', 'pending')->latest('id')->first()
            : null;
    }
}
