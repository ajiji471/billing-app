<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

$sendTime = Schema::hasTable('settings') && ($value = Setting::get('wa_send_time', '08:00'))
    ? (string) $value
    : '08:00';

Schedule::command('wa:send-reminders')
    ->dailyAt($sendTime)
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/schedule-wa.log'));
