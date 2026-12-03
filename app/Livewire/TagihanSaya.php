<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class TagihanSaya extends Component
{
    public function render()
    {
        $customer = auth()->user()->customers()->where('status', 'active')->first();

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
}
