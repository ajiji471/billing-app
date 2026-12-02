<?php

namespace App\Livewire;

use App\Models\Customer;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class PendaftaranIndex extends Component
{
    #[Url]
    public string $filter = 'pending';

    public function render()
    {
        $customers = Customer::with('package', 'user')
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
            ->latest()
            ->paginate(10);

        return view('livewire.pendaftaran-index', [
            'customers' => $customers,
            'filters' => [
                'pending' => 'Menunggu',
                'approved' => 'Disetujui',
                'active' => 'Aktif',
                'rejected' => 'Ditolak',
                'all' => 'Semua',
            ],
        ]);
    }
}
