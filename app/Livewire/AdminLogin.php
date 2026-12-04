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
    public string $mode = 'owner';

    public string $phone = '';

    public string $code = '';

    public string $password = '';

    public bool $codeSent = false;

    public bool $passwordMode = false;

    public function sendCode(OtpService $otp): void
    {
        abort_unless($this->mode === 'owner', 403);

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
        abort_unless($this->mode === 'owner', 403);

        $this->validate(['password' => ['required']]);
        $phone = OtpService::normalizePhone($this->phone);
        $key = 'login-password:'.$phone;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => 'Terlalu sering. Coba lagi nanti.']);
        }

        $user = User::where('role', 'admin')->where('phone', $phone)->first();

        if (! $user || ! $user->password || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 3600);
            throw ValidationException::withMessages(['password' => 'Kredensial salah.']);
        }

        RateLimiter::clear($key);
        $this->login($user);
    }

    public function loginAsCustomer(): void
    {
        $this->validate([
            'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
            'password' => ['required'],
        ]);
        $phone = OtpService::normalizePhone($this->phone);
        $key = 'login-password:'.$phone;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['password' => 'Terlalu sering. Coba lagi nanti.']);
        }

        $user = User::where('role', 'customer')->where('phone', $phone)->first();

        if (! $user || ! $user->password || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 3600);
            throw ValidationException::withMessages(['password' => 'Kredensial salah.']);
        }

        if (! $user->customers()->where('status', 'active')->exists()) {
            RateLimiter::hit($key, 3600);
            throw ValidationException::withMessages(['phone' => 'Akun belum aktif.']);
        }

        RateLimiter::clear($key);
        $this->login($user);
    }

    private function login(User $user): void
    {
        Auth::login($user);
        session()->regenerate();
        $this->redirect(route($user->isAdmin() ? 'dashboard' : 'billing.my'));
    }

    public function render()
    {
        return view('livewire.admin-login');
    }
}
