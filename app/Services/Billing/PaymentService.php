<?php

namespace App\Services\Billing;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Midtrans\MidtransService;

class PaymentService
{
    public function __construct(private MidtransService $midtrans) {}

    /**
     * Buat percobaan pembayaran Midtrans + transaksi Snap.
     *
     * @return array{payment: Payment, redirect_url: string|null, token: string|null}
     */
    public function startMidtrans(Invoice $invoice, ?string $finishUrl = null): array
    {
        $payment = $invoice->payments()->create([
            'method' => 'midtrans',
            'amount' => $invoice->amount,
            'fee' => (int) Setting::get('midtrans_fee', '0'),
            'status' => 'pending',
            'submitted_at' => now(),
        ]);
        $payment->update(['midtrans_order_id' => 'MT-'.$invoice->number.'-'.$payment->id]);

        $snap = $this->midtrans->createSnapTransaction(
            $payment->midtrans_order_id,
            $payment->amount + $payment->fee,
            [
                'first_name' => $invoice->customer->user?->name ?? 'Pelanggan',
                'phone' => $invoice->customer->phone,
            ],
            'Langganan WiFi '.$invoice->period_start->format('F Y'),
            $finishUrl ? ['finish_redirect_url' => $finishUrl] : [],
        );

        return ['payment' => $payment, 'redirect_url' => $snap['redirect_url'] ?? null, 'token' => $snap['token'] ?? null];
    }

    public function submitManual(Invoice $invoice, string $proofPath): Payment
    {
        $payment = $invoice->payments()->create([
            'method' => 'transfer',
            'amount' => $invoice->amount,
            'fee' => 0,
            'proof_path' => $proofPath,
            'status' => 'pending_verification',
            'submitted_at' => now(),
        ]);
        $invoice->update(['status' => 'pending_verification']);
        $this->log('submitted_proof', $invoice, 'customer');

        return $payment;
    }

    /**
     * Transisi status payment+invoice dari status transaksi Midtrans (webhook/sinkron manual). Idempotent.
     */
    public function handleStatus(Payment $payment, string $transactionStatus, ?string $rawPayload = null): void
    {
        if ($payment->status === 'success') {
            return;
        }

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            $payment->update(['status' => 'success', 'raw_payload' => $rawPayload]);
            $payment->invoice()->update(['status' => 'paid', 'paid_at' => now()]);
            $this->log('payment_paid', $payment->invoice);
        } elseif (in_array($transactionStatus, ['failure', 'expire', 'deny', 'cancel'], true)) {
            $payment->update(['status' => 'failed', 'raw_payload' => $rawPayload]);
            $this->log('payment_failed', $payment->invoice);
        }
    }

    private function log(string $action, Invoice $invoice): void
    {
        ActivityLog::create([
            'actor' => 'system',
            'action' => $action,
            'target_type' => $invoice->getMorphClass(),
            'target_id' => $invoice->id,
            'created_at' => now(),
        ]);
    }
}
