<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Package;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class PaketIndex extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'semua';

    public function render()
    {
        $counts = [
            'semua' => Package::count(),
            'active' => Package::where('is_active', true)->count(),
            'inactive' => Package::where('is_active', false)->count(),
        ];

        $packages = Package::query()
            ->withCount(['customers as subscribers_count' => fn ($query) => $query->where('status', 'active')])
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('speed', 'like', $term));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('livewire.paket-index', [
            'packages' => $packages,
            'counts' => $counts,
            'activeSubscribers' => Customer::where('status', 'active')->count(),
            'filters' => [
                'semua' => 'Semua',
                'active' => 'Aktif',
                'inactive' => 'Nonaktif',
            ],
        ]);
    }
}
