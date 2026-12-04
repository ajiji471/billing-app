<?php

namespace App\Livewire;

use App\Models\Payment;
use App\Services\Billing\PaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class VerifyPayments extends Component
{
    #[Url]
    public string $method = 'semua';

    /** @var array<int, bool> */
    public array $rejecting = [];

    /** @var array<int, string> */
    public array $rejectReasons = [];

    public ?string $notice = null;

    public ?int $previewId = null;

    public function openPreview(int $paymentId): void
    {
        $this->previewId = $paymentId;
    }

    public function closePreview(): void
    {
        $this->previewId = null;
    }

    public function approve(int $paymentId, PaymentService $service): void
    {
        $payment = $this->queuedPayment($paymentId);

        if (! $payment) {
            return;
        }

        $service->verifyPayment($payment, auth()->user(), true);
        $this->forgetRow($paymentId);
        $this->notice = 'Bukti disetujui — tagihan telah lunas.';
    }

    public function toggleReject(int $paymentId): void
    {
        $this->rejecting[$paymentId] = ! ($this->rejecting[$paymentId] ?? false);
        unset($this->rejectReasons[$paymentId]);
    }

    public function reject(int $paymentId, PaymentService $service): void
    {
        $payment = $this->queuedPayment($paymentId);

        if (! $payment) {
            return;
        }

        $reason = trim($this->rejectReasons[$paymentId] ?? '');

        if ($reason === '') {
            $this->addError("rejectReasons.{$paymentId}", 'Alasan penolakan wajib diisi.');

            return;
        }

        $service->verifyPayment($payment, auth()->user(), false, $reason);
        $this->forgetRow($paymentId);
        $this->notice = 'Bukti ditolak — tagihan kembali belum bayar.';
    }

    public function render()
    {
        $queue = Payment::query()
            ->where('status', 'pending_verification')
            ->when($this->method !== 'semua', fn ($query) => $query->where('method', $this->method))
            ->with(['invoice.customer.user', 'invoice.customer.package'])
            ->orderBy('submitted_at')
            ->get();

        $preview = $this->previewId !== null
            ? Payment::query()
                ->whereKey($this->previewId)
                ->where('status', 'pending_verification')
                ->with(['invoice.customer.user'])
                ->first()
            : null;

        return view('livewire.verify-payments', [
            'queue' => $queue,
            'preview' => $preview,
            'total' => (int) Payment::where('status', 'pending_verification')->count(),
            'methodCounts' => Payment::query()
                ->selectRaw('method, count(*) as count')
                ->where('status', 'pending_verification')
                ->groupBy('method')
                ->pluck('count', 'method'),
        ]);
    }

    private function queuedPayment(int $paymentId): ?Payment
    {
        return Payment::query()->whereKey($paymentId)->where('status', 'pending_verification')->first();
    }

    private function forgetRow(int $paymentId): void
    {
        unset($this->rejecting[$paymentId], $this->rejectReasons[$paymentId]);
    }
}
