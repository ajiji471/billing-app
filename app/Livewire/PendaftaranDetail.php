<?php

namespace App\Livewire;

use App\Actions\LogActivity;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class PendaftaranDetail extends Component
{
    public Customer $customer;

    public string $rejectReason = '';

    public function mount(Customer $customer): void
    {
        $this->customer = $customer;
    }

    public function approve(): void
    {
        if ($this->customer->status !== 'pending') {
            throw ValidationException::withMessages(['error' => 'Hanya pendaftaran menunggu yang bisa disetujui.']);
        }

        $this->customer->update([
            'status' => 'approved',
            'approved_at' => now(),
            'reject_reason' => null,
            'install_token' => $this->customer->install_token ?? Str::random(40),
        ]);
        LogActivity::run(Auth::user(), 'approved', $this->customer);
    }

    public function reject(): void
    {
        $this->validate(
            ['rejectReason' => ['required', 'string', 'max:255']],
            [
                'rejectReason.required' => 'Alasan penolakan wajib diisi.',
                'rejectReason.max' => 'Alasan penolakan maksimal 255 karakter.',
            ],
        );

        if ($this->customer->status !== 'pending') {
            throw ValidationException::withMessages(['error' => 'Hanya pendaftaran menunggu yang bisa ditolak.']);
        }

        $this->customer->update([
            'status' => 'rejected',
            'reject_reason' => $this->rejectReason,
        ]);
        LogActivity::run(Auth::user(), 'rejected', $this->customer, ['reason' => $this->rejectReason]);
    }

    public function markInstalled(): void
    {
        if ($this->customer->status !== 'approved') {
            throw ValidationException::withMessages(['error' => 'Setujui dulu sebelum menandai terpasang.']);
        }

        $this->customer->update([
            'status' => 'active',
            'installed_at' => now(),
            'start_date' => today(),
        ]);
        LogActivity::run(Auth::user(), 'installed', $this->customer);
    }

    public function render()
    {
        return view('livewire.pendaftaran-detail');
    }
}
