<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Package;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class RegisterWizard extends Component
{
    public int $step = 1;

    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public ?int $packageId = null;

    public string $notes = '';

    public string $code = '';

    public bool $codeSent = false;

    public bool $otpVerified = false;

    public bool $submitted = false;

    public function sendCode(OtpService $otp): void
    {
        $this->validate(['phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/']]);

        $key = 'otp-register:'.OtpService::normalizePhone($this->phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['phone' => 'Terlalu sering. Coba lagi nanti.']);
        }

        $phone = OtpService::normalizePhone($this->phone);
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor sudah terdaftar.']);
        }

        RateLimiter::hit($key, 3600);
        $otp->send('register', $phone);
        $this->codeSent = true;
    }

    public function verifyCode(OtpService $otp): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);
        $phone = OtpService::normalizePhone($this->phone);

        if (! $otp->verify('register', $phone, $this->code)) {
            throw ValidationException::withMessages(['code' => 'Kode salah atau kedaluwarsa.']);
        }

        $this->otpVerified = true;
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
            ]);
            if (! $this->otpVerified) {
                throw ValidationException::withMessages(['code' => 'Verifikasi nomor dulu.']);
            }
            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            $this->validate([
                'address' => ['required', 'string', 'max:255'],
                'packageId' => ['required', 'exists:packages,id'],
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

    public function submit(OtpService $otp): void
    {
        if ($this->step !== 3 || ! $this->otpVerified) {
            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
            'address' => ['required', 'string', 'max:255'],
            'packageId' => ['required', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = OtpService::normalizePhone($this->phone);
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor sudah terdaftar.']);
        }

        $user = User::create([
            'name' => $this->name,
            'phone' => $phone,
            'role' => 'customer',
            'phone_verified_at' => now(),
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
