<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\WaMessage;
use App\Services\Fonnte\FonnteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWaMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(public WaMessage $message) {}

    public function handle(FonnteService $fonnte): void
    {
        try {
            $fonnte->send((string) config('services.fonnte.device_token'), $this->message->phone, $this->message->message);
        } catch (Throwable $e) {
            $this->message->update(['status' => 'failed', 'error' => $e->getMessage()]);
            $this->log($this->message, 'wa_message_failed', ['error' => $e->getMessage()]);

            return;
        }

        $this->message->update(['status' => 'sent', 'sent_at' => now()]);
        $this->log($this->message, 'wa_message_sent');
    }

    private function log(WaMessage $message, string $action, ?array $meta = null): void
    {
        ActivityLog::create([
            'actor_id' => null,
            'actor' => 'system',
            'action' => $action,
            'target_type' => $message->invoice?->getMorphClass() ?? 'invoice',
            'target_id' => $message->invoice_id,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
