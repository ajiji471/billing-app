<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Billing\PaymentService;
use App\Services\Midtrans\MidtransService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class TagihanSaya extends Component
{
    private const MAX_SYNC_PER_PAGE = 10;

    public function render(MidtransService $midtrans, PaymentService $service)
    {
        $customer = auth()->user()->customers()->whereIn('status', ['active', 'overdue'])->first();

        if ($customer) {
            $this->syncPendingMidtrans($customer, $midtrans, $service);
        }

        $invoices = $customer
            ? $customer->invoices()
                ->with('payments')
                ->orderByDesc('period_start')
                ->orderBy('due_date')
                ->get()
            : collect();

        return view('livewire.tagihan-saya', [
            'invoices' => $invoices,
        ]);
    }

    /**
     * Webhook tak sampai di dev/lokal; sinkronkan status resmi Midtrans
     * untuk payment pending milik invoice yang masih unpaid.
     */
    private function syncPendingMidtrans(Customer $customer, MidtransService $midtrans, PaymentService $service): void
    {
        $payments = Payment::query()
            ->where('method', 'midtrans')
            ->where('status', 'pending')
            ->whereHas('invoice', fn ($q) => $q
                ->where('customer_id', $customer->id)
                ->where('status', 'unpaid'))
            ->limit(self::MAX_SYNC_PER_PAGE)
            ->get();

        foreach ($payments as $payment) {
            try {
                $status = $midtrans->getStatus($payment->midtrans_order_id);
                $service->handleStatus($payment, (string) ($status['transaction_status'] ?? ''), json_encode($status));
            } catch (\Throwable) {
                // cek status manual tetap tersedia di halaman bayar
            }
        }
    }
}
