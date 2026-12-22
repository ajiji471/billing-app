<?php

namespace App\Livewire;

use App\Actions\LogActivity;
use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class TagihanIndex extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'semua';

    public function publishNow(): void
    {
        $unpublished = Invoice::whereNull('published_at')->get();

        if ($unpublished->isEmpty()) {
            session()->flash('notice', 'Tidak ada tagihan yang belum terbit.');

            return;
        }

        foreach ($unpublished as $invoice) {
            $invoice->update(['published_at' => now()]);
            LogActivity::run(auth()->user(), 'invoice_published', $invoice, ['via' => 'manual']);
        }

        session()->flash('notice', $unpublished->count().' tagihan diterbitkan.');
    }

    public function render()
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $statusCounts = Invoice::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overdue = fn ($query) => $query
            ->where('status', 'unpaid')
            ->where('due_date', '<', today());

        $counts = [
            'semua' => (int) $statusCounts->sum(),
            'paid' => (int) ($statusCounts['paid'] ?? 0),
            'pending_verification' => (int) ($statusCounts['pending_verification'] ?? 0),
            'unpaid' => (int) ($statusCounts['unpaid'] ?? 0),
            'overdue' => Invoice::where($overdue)->count(),
            'this_month' => Invoice::whereBetween('period_start', [$monthStart, $monthEnd])->count(),
            'unpublished' => Invoice::whereNull('published_at')->count(),
        ];

        $invoices = Invoice::query()
            ->with(['customer.user', 'customer.package'])
            ->when($this->status === 'overdue', $overdue)
            ->when($this->status === 'unpublished', fn ($query) => $query->whereNull('published_at'))
            ->when(in_array($this->status, ['paid', 'pending_verification', 'unpaid'], true), fn ($query) => $query->where('status', $this->status))
            ->when($this->status === 'this_month', fn ($query) => $query->whereBetween('period_start', [$monthStart, $monthEnd]))
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('number', 'like', $term)
                    ->orWhereHas('customer.user', fn ($user) => $user->where('name', 'like', $term)));
            })
            ->orderByDesc('period_start')
            ->orderBy('due_date')
            ->orderBy('number')
            ->paginate(10)
            ->withQueryString();

        return view('livewire.tagihan-index', [
            'invoices' => $invoices,
            'counts' => $counts,
            'paidThisMonth' => (int) Invoice::where('status', 'paid')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount'),
            'filters' => [
                'semua' => 'Semua',
                'paid' => 'Lunas',
                'pending_verification' => 'Menunggu verifikasi',
                'unpaid' => 'Belum bayar',
                'overdue' => 'Menunggak',
                'this_month' => 'Bulan ini',
                'unpublished' => 'Belum terbit',
            ],
        ]);
    }
}
