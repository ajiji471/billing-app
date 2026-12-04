<?php

namespace App\Console\Commands;

use App\Actions\SendRemindersToAll;
use App\Models\Setting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('wa:send-reminders {--force : Kirim ulang paksa, abaikan filter hari ini}')]
#[Description('Kirim pengingat tagihan WhatsApp ke pelanggan yang belum bayar (anti-spam: 1x per invoice per hari)')]
class SendWaReminders extends Command
{
    public function handle(SendRemindersToAll $service): int
    {
        if (Setting::get('wa_reminders_enabled', '1') !== '1' && ! $this->option('force')) {
            $this->info('Pengingat WhatsApp dinonaktifkan (wa_reminders_enabled=0).');

            return self::SUCCESS;
        }

        $sent = $service->run((bool) $this->option('force'));

        $this->info("Pengingat selesai. {$sent} pesan diantrekan ke WhatsApp.");

        return self::SUCCESS;
    }
}
