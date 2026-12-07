<?php

namespace App\Services\Billing;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Midtrans\MidtransService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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

        $snap = null;

        try {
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
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'raw_payload' => json_encode(['error' => $e->getMessage()])]);
            $this->log($invoice, 'payment_failed', null, ['error' => $e->getMessage()]);

            throw new RuntimeException('Gagal membuat transaksi Midtrans: '.$e->getMessage(), 0, $e);
        }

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
        $this->log($invoice, 'submitted_proof');

        return $payment;
    }

    /**
     * Transisi status payment+invoice dari status transaksi Midtrans (webhook/sinkron manual). Idempotent.
     * Midtrans mengirim ulang webhook sampai di-ack; lock baris membuat retry beruntun aman.
     */
    public function handleStatus(Payment $payment, string $transactionStatus, ?string $rawPayload = null): void
    {
        if (! in_array($transactionStatus, ['capture', 'settlement', 'failure', 'expire', 'deny', 'cancel'], true)) {
            return;
        }

        DB::transaction(function () use ($payment, $transactionStatus, $rawPayload) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->status === 'success') {
                return;
            }

            if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
                $locked->update(['status' => 'success', 'raw_payload' => $rawPayload]);
                $locked->invoice()->update(['status' => 'paid', 'paid_at' => now()]);
                $this->log($locked->invoice, 'payment_paid');
            } else {
                $locked->update(['status' => 'failed', 'raw_payload' => $rawPayload]);
                $this->log($locked->invoice, 'payment_failed');
            }
        });
    }

    /**
     * Verifikasi bukti transfer manual oleh admin. Idempotent: hanya payment
     * `pending_verification` yang diproses; invoice yang sudah lunas (mis. overlap
     * webhook Midtrans) memblokir persetujuan.
     */
    public function verifyPayment(Payment $payment, User $admin, bool $approve, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $admin, $approve, $reason) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'pending_verification') {
                return;
            }

            $invoice = $locked->invoice;

            if ($approve) {
                if ($invoice->status === 'paid') {
                    throw ValidationException::withMessages(['error' => 'Tagihan sudah lunas melalui pembayaran lain.']);
                }

                $locked->update([
                    'status' => 'success',
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ]);
                $invoice->update(['status' => 'paid', 'paid_at' => now()]);
                $this->log($invoice, 'payment_verified', $admin);
            } else {
                $locked->update([
                    'status' => 'failed',
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                    'reject_reason' => $reason,
                ]);
                if (in_array($invoice->status, ['pending_verification', 'unpaid'], true)) {
                    $invoice->update(['status' => 'unpaid', 'paid_at' => null]);
                }
                $this->log($invoice, 'payment_rejected', $admin, ['reason' => $reason]);
            }
        });
    }

    private function log(Invoice $invoice, string $action, ?User $actor = null, ?array $meta = null): void
    {
        ActivityLog::create([
            'actor_id' => $actor?->id,
            'actor' => $actor?->role ?? 'system',
            'action' => $action,
            'target_type' => $invoice->getMorphClass(),
            'target_id' => $invoice->id,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
