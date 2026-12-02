<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class AdminLogin extends Component
{
    public string $phone = '';

    public string $code = '';

    public string $password = '';

    public bool $codeSent = false;

    public bool $passwordMode = false;

    public function sendCode(OtpService $otp): void
    {
        $this->validate(['phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/']]);

        $key = 'otp-login:'.OtpService::normalizePhone($this->phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['phone' => 'Terlalu sering. Coba lagi nanti.']);
        }

        $phone = OtpService::normalizePhone($this->phone);
        if (! User::where('role', 'admin')->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor admin belum terdaftar.']);
        }

        RateLimiter::hit($key, 3600);
        $otp->send('login', $phone);
        $this->codeSent = true;
    }

    public function verify(OtpService $otp): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);
        $phone = OtpService::normalizePhone($this->phone);

        if (! $otp->verify('login', $phone, $this->code)) {
            throw ValidationException::withMessages(['code' => 'Kode salah atau kedaluwarsa.']);
        }

        $this->login(User::where('role', 'admin')->where('phone', $phone)->firstOrFail());
    }

    public function loginWithPassword(): void
    {
        $this->validate(['password' => ['required']]);
        $phone = OtpService::normalizePhone($this->phone);
        $user = User::where('role', 'admin')->where('phone', $phone)->first();

        if (! $user || ! $user->password || ! Hash::check($this->password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kredensial salah.']);
        }

        $this->login($user);
    }

    private function login(User $user): void
    {
        Auth::login($user);
        session()->regenerate();
        $this->redirect(route('pendaftaran.index'));
    }

    public function render()
    {
        return view('livewire.admin-login');
    }
}
