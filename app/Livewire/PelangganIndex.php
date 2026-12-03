<?php

namespace App\Livewire;

use App\Models\Customer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class PelangganIndex extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'semua';

    public function render()
    {
        $statusCounts = Customer::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overdue = fn ($query) => $query->whereHas('invoices', fn ($invoices) => $invoices
            ->where('status', 'unpaid')
            ->where('due_date', '<', today()));

        $counts = [
            'semua' => (int) $statusCounts->sum(),
            'active' => (int) ($statusCounts['active'] ?? 0),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'overdue' => Customer::where($overdue)->count(),
            'stopped' => (int) ($statusCounts['stopped'] ?? 0),
        ];

        $customers = Customer::query()
            ->with(['user', 'package'])
            ->when($this->status === 'overdue', $overdue)
            ->when(in_array($this->status, ['active', 'pending', 'approved', 'stopped'], true), fn ($query) => $query->where('status', $this->status))
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->whereHas('user', fn ($user) => $user->where('name', 'like', $term))
                    ->orWhere('phone', 'like', $term));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('livewire.pelanggan-index', [
            'customers' => $customers,
            'counts' => $counts,
            'filters' => [
                'semua' => 'Semua',
                'active' => 'Aktif',
                'pending' => 'Menunggu',
                'approved' => 'Disetujui',
                'overdue' => 'Menunggak',
                'stopped' => 'Berhenti',
            ],
        ]);
    }
}
