<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Payment;
use App\Services\Billing\PaymentService;
use App\Services\Midtrans\MidtransService;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class TagihanSaya extends Component
{
    private const MAX_SYNC_PER_CLICK = 5;

    public function refreshStatus(MidtransService $midtrans, PaymentService $service): void
    {
        $customer = $this->customer();

        if (! $customer) {
            return;
        }

        $changed = 0;
        $ratedInvoice = null;

        foreach ($this->pendingPayments($customer) as $payment) {
            try {
                $status = $midtrans->getStatus($payment->midtrans_order_id);
                $before = $payment->status;
                $service->handleStatus($payment, (string) ($status['transaction_status'] ?? ''), json_encode($status));

                if ($payment->fresh()->status !== $before) {
                    $changed++;
                }

                $invoice = $payment->invoice()->first();

                if ($invoice && $invoice->status === 'paid' && ! $invoice->rating()->exists()) {
                    $ratedInvoice = $invoice;
                }
            } catch (\Throwable) {
                // biarkan pending; cek manual tetap tersedia di halaman bayar
            }
        }

        if ($ratedInvoice) {
            $this->redirect(route('rating.create', $ratedInvoice));

            return;
        }

        session()->flash('status', $changed > 0
            ? $changed.' status pembayaran diperbarui.'
            : 'Belum ada perubahan status pembayaran.');
    }

    public function render()
    {
        $customer = $this->customer();

        return view('livewire.tagihan-saya', [
            'invoices' => $customer
                ? $customer->invoices()->published()->with('rating')->orderByDesc('period_start')->orderBy('due_date')->paginate(10)
                : null,
            'hasPendingPayment' => $customer ? $this->pendingPayments($customer)->isNotEmpty() : false,
        ]);
    }

    private function customer(): ?Customer
    {
        return auth()->user()->customers()->whereIn('status', ['active', 'overdue'])->first();
    }

    /**
     * @return Collection<int, Payment>
     */
    private function pendingPayments(Customer $customer)
    {
        return Payment::query()
            ->where('method', 'midtrans')
            ->where('status', 'pending')
            ->whereHas('invoice', fn ($query) => $query
                ->where('customer_id', $customer->id)
                ->where('status', 'unpaid'))
            ->limit(self::MAX_SYNC_PER_CLICK)
            ->get();
    }
}
