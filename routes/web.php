<?php

use App\Http\Controllers\MidtransWebhookController;
use App\Livewire\AdminLogin;
use App\Livewire\BayarTagihan;
use App\Livewire\BeriPenilaian;
use App\Livewire\Dashboard;
use App\Livewire\KonfirmasiPemasangan;
use App\Livewire\PaketIndex;
use App\Livewire\PelangganIndex;
use App\Livewire\PendaftaranDetail;
use App\Livewire\PendaftaranIndex;
use App\Livewire\RegisterWizard;
use App\Livewire\Settings;
use App\Livewire\TagihanIndex;
use App\Livewire\TagihanSaya;
use App\Livewire\VerifyPayments;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Rating;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    $user = auth()->user();

    if ($user) {
        return redirect()->route($user->isAdmin() ? 'dashboard' : 'billing.my');
    }

    return view('landing', [
        'packages' => Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get(['name', 'speed', 'price']),
        'customerCount' => Customer::query()->where('status', 'active')->count(),
        'summary' => Rating::summary(),
    ]);
})->name('home');

Route::get('/login', AdminLogin::class)->name('login');
Route::get('/daftar', RegisterWizard::class)->name('register');
Route::get('/daftar/konfirmasi/{token}', KonfirmasiPemasangan::class)->name('install.confirm');

Route::post('/logout', function () {
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::post('/webhook/midtrans', MidtransWebhookController::class)->name('webhook.midtrans');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/pendaftaran', PendaftaranIndex::class)->name('pendaftaran.index');
    Route::get('/pendaftaran/{customer}', PendaftaranDetail::class)->name('pendaftaran.detail');

    Route::get('/pelanggan', PelangganIndex::class)->name('customers.index');
    Route::get('/paket', PaketIndex::class)->name('packages.index');
    Route::get('/tagihan', TagihanIndex::class)->name('invoices.index');
    Route::get('/verifikasi', VerifyPayments::class)->name('verify.index');
    Route::get('/verifikasi/{payment}/bukti', function (Payment $payment) {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    })->name('verify.proof');
    Route::get('/pengaturan', Settings::class)->name('settings.index');
});

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/tagihan-saya', TagihanSaya::class)->name('billing.my');
    Route::get('/tagihan/{invoice}/bayar', BayarTagihan::class)->name('invoices.pay');
    Route::get('/tagihan/{invoice}/rating', BeriPenilaian::class)->name('rating.create');
});
