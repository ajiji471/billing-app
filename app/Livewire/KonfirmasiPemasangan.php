<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Customer;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class KonfirmasiPemasangan extends Component
{
    public string $token = '';

    public ?Customer $customer = null;

    public bool $done = false;

    public bool $invalid = false;

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->customer = Customer::where('install_token', $token)
            ->where('status', 'approved')
            ->first();
        $this->invalid = $this->customer === null;
    }

    public function confirm(): void
    {
        if (! $this->customer || $this->customer->status !== 'approved') {
            $this->invalid = true;

            return;
        }

        $this->customer->update([
            'status' => 'active',
            'installed_at' => now(),
            'start_date' => today(),
        ]);

        ActivityLog::create([
            'actor' => 'customer',
            'action' => 'installed_confirmed',
            'target_type' => $this->customer->getMorphClass(),
            'target_id' => $this->customer->id,
            'created_at' => now(),
        ]);

        $this->done = true;
    }

    public function render()
    {
        return view('livewire.konfirmasi-pemasangan');
    }
}
