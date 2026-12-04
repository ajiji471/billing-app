<?php

namespace App\Livewire;

use App\Actions\TemplateRenderer;
use App\Models\Setting;
use App\Models\WaMessage;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Settings extends Component
{
    public string $template = '';

    public string $sendTime = '08:00';

    public bool $remindersEnabled = true;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->template = (string) (Setting::get('wa_template_tagihan') ?? TemplateRenderer::DEFAULT_TEMPLATE);
        $this->sendTime = (string) (Setting::get('wa_send_time', '08:00') ?: '08:00');
        $this->remindersEnabled = Setting::get('wa_reminders_enabled', '1') === '1';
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

    public function render()
    {
        return view('livewire.settings', [
            'hasSent' => (int) WaMessage::where('status', 'sent')->count(),
            'hasFailed' => (int) WaMessage::where('status', 'failed')->count(),
        ]);
    }
}
