<?php

namespace App\Livewire;

use App\Actions\TemplateRenderer;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Settings extends Component
{
    public string $template = '';

    public string $sendTime = '08:00';

    public bool $remindersEnabled = true;

    public ?string $notice = null;

    public string $name = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $this->template = (string) (Setting::get('wa_template_tagihan') ?? TemplateRenderer::DEFAULT_TEMPLATE);
        $this->sendTime = (string) (Setting::get('wa_send_time', '08:00') ?: '08:00');
        $this->remindersEnabled = Setting::get('wa_reminders_enabled', '1') === '1';

        $this->name = (string) auth()->user()->name;
        $this->phone = (string) auth()->user()->phone;
    }

    public function save(): void
    {
        $this->validate([
            'template' => ['required', 'string'],
            'sendTime' => ['required', 'date_format:H:i'],
        ]);

        Setting::updateOrCreate(['key' => 'wa_template_tagihan'], ['value' => trim($this->template)]);
        Setting::updateOrCreate(['key' => 'wa_send_time'], ['value' => $this->sendTime]);
        Setting::updateOrCreate(['key' => 'wa_reminders_enabled'], ['value' => $this->remindersEnabled ? '1' : '0']);

        $this->notice = 'Pengaturan notifikasi WhatsApp disimpan.';
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(0|62)8[0-9]{8,12}$/'],
        ]);

        $phone = OtpService::normalizePhone($this->phone);

        $taken = User::query()->where('phone', $phone)->where('id', '!=', auth()->id())->exists();
        if ($taken) {
            $this->addError('phone', 'Nomor HP sudah dipakai akun lain.');

            return;
        }

        auth()->user()->update(['name' => trim($this->name), 'phone' => $phone]);
        $this->notice = 'Pengaturan akun disimpan.';
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required'],
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required'],
        ], [
            'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
            'newPassword.required' => 'Kata sandi baru wajib diisi.',
            'newPassword.min' => 'Kata sandi baru minimal 8 karakter.',
            'newPassword.same' => 'Konfirmasi kata sandi baru tidak cocok.',
            'newPasswordConfirmation.required' => 'Konfirmasi kata sandi baru wajib diisi.',
        ]);

        if (! Hash::check($this->currentPassword, auth()->user()->password)) {
            $this->addError('currentPassword', 'Kata sandi saat ini salah.');

            return;
        }

        auth()->user()->update(['password' => $this->newPassword]);
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->notice = 'Kata sandi berhasil diubah.';
    }

    public function render()
    {
        return view('livewire.settings', [
            'hasSent' => (int) WaMessage::where('status', 'sent')->count(),
            'hasFailed' => (int) WaMessage::where('status', 'failed')->count(),
        ]);
    }
}
