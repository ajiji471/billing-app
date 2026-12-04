<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Package;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class RegisterWizard extends Component
{
    public int $step = 1;

    public string $name = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $address = '';

    public ?int $packageId = null;

    public string $notes = '';

    public bool $submitted = false;

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            if (User::where('phone', OtpService::normalizePhone($this->phone))->exists()) {
                throw ValidationException::withMessages(['phone' => 'Nomor sudah terdaftar.']);
            }

            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            $this->validate([
                'address' => ['required', 'string', 'max:255'],
                'packageId' => ['required', Rule::exists('packages', 'id')->where('is_active', true)],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);
            $this->step = 3;
        }
    }

    public function prevStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function submit(): void
    {
        if ($this->step !== 3) {
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['required', 'string', 'max:255'],
            'packageId' => ['required', Rule::exists('packages', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = OtpService::normalizePhone($this->phone);
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor sudah terdaftar.']);
        }

        $user = User::create([
            'name' => $this->name,
            'phone' => $phone,
            'password' => $this->password,
            'role' => 'customer',
        ]);

        $customer = $user->customers()->create([
            'package_id' => $this->packageId,
            'phone' => $phone,
            'address' => $this->address,
            'notes' => $this->notes !== '' ? $this->notes : null,
            'status' => 'pending',
            'install_token' => Str::random(40),
        ]);

        ActivityLog::create([
            'actor' => 'guest',
            'action' => 'registered',
            'target_type' => $customer->getMorphClass(),
            'target_id' => $customer->id,
            'created_at' => now(),
        ]);

        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.register-wizard', [
            'packages' => Package::where('is_active', true)->orderBy('name')->get(),
            'selectedPackage' => $this->packageId
                ? Package::find($this->packageId)
                : null,
        ]);
    }
}
