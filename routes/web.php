<?php

use App\Livewire\AdminLogin;
use App\Livewire\Dashboard;
use App\Livewire\KonfirmasiPemasangan;
use App\Livewire\PendaftaranDetail;
use App\Livewire\PendaftaranIndex;
use App\Livewire\RegisterWizard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return redirect()->route($user?->isAdmin() ? 'dashboard' : 'login');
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

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/pendaftaran', PendaftaranIndex::class)->name('pendaftaran.index');
    Route::get('/pendaftaran/{customer}', PendaftaranDetail::class)->name('pendaftaran.detail');
});
