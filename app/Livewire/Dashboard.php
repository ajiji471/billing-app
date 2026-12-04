<?php

namespace App\Livewire;

use App\Actions\SendRemindersToAll;
use App\Actions\SendReminderToInvoice;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public ?string $waNotice = null;

    public function remind(int $invoiceId, SendReminderToInvoice $send): void
    {
        $invoice = $this->unpaid($invoiceId);

        if (! $invoice) {
            return;
        }

        $sent = $send->run($invoice, force: true);
        $this->waNotice = $sent ? 'Pengingat dikirim ke WhatsApp.' : 'Pesan sudah terkirim hari ini.';
    }

    public function remindAll(SendRemindersToAll $send): void
    {
        $sent = $send->run(force: true);
        $this->waNotice = "Pengingat dikirim ke WhatsApp untuk {$sent} tagihan.";
    }

    private function unpaid(int $invoiceId): ?Invoice
    {
        return Invoice::query()
            ->whereIn('status', ['unpaid', 'pending_verification'])
            ->whereBetween('period_start', [now()->startOfMonth(), now()->endOfMonth()])
            ->whereKey($invoiceId)
            ->first();
    }

    public function render()
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $lastStart = now()->subMonth()->startOfMonth();
        $lastEnd = now()->subMonth()->endOfMonth();

        $revenue = (int) Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $prevRevenue = (int) Invoice::where('status', 'paid')
            ->whereBetween('paid_at', [$lastStart, $lastEnd])
            ->sum('amount');

        $deltaPct = $prevRevenue > 0 ? round(($revenue - $prevRevenue) / $prevRevenue * 100, 1) : null;

        $unpaidInvoices = Invoice::with(['customer.user', 'customer.package'])
            ->where('status', '!=', 'paid')
            ->whereBetween('period_start', [$monthStart, $monthEnd])
            ->orderBy('due_date')
            ->orderBy('number')
            ->limit(5)
            ->get();

        $verificationQueue = Payment::with(['invoice.customer.user', 'invoice.customer.package'])
            ->where('status', 'pending_verification')
            ->orderBy('submitted_at')
            ->get();

        $latePayers = Customer::withCount([
            'invoices as late_count' => fn ($q) => $q->where('status', 'unpaid')->where('due_date', '<', now()),
        ])
            ->orderByDesc('late_count')
            ->limit(5)
            ->get()
            ->filter(fn (Customer $c) => $c->late_count > 0)
            ->take(3)
            ->values();

        return view('livewire.dashboard', [
            'revenue' => $revenue,
            'revenueDeltaPct' => $deltaPct,
            'outstanding' => (int) Invoice::where('status', '!=', 'paid')
                ->whereBetween('period_start', [$monthStart, $monthEnd])
                ->sum('amount'),
            'unpaidCount' => $unpaidInvoices->count(),
            'activeCount' => Customer::where('status', 'active')->count(),
            'newThisMonth' => Customer::where('status', 'active')
                ->whereBetween('start_date', [$monthStart, $monthEnd])
                ->count(),
            'pendingVerification' => $verificationQueue->count(),
            'unpaidInvoices' => $unpaidInvoices,
            'verificationQueue' => $verificationQueue,
            'latePayers' => $latePayers,
        ]);
    }
}
