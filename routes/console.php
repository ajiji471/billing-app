<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

$sendTime = '08:00';
$publishTime = '08:00';

try {
    if (Schema::hasTable('settings')) {
        $sendTime = (string) Setting::get('wa_send_time', '08:00') ?: '08:00';
        $publishTime = (string) Setting::get('invoice_publish_time', '08:00') ?: '08:00';
    }
} catch (Throwable) {
    // DB bisa belum tersedia saat bootstrap artisan (migrate/optimize/storage:link).
}

Schedule::command('wa:send-reminders')
    ->dailyAt($sendTime)
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/schedule-wa.log'));

Schedule::command('invoices:publish-due')
    ->dailyAt($publishTime)
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/schedule-publish.log'));
