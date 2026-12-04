<?php

namespace App\Actions;

use App\Jobs\SendWaMessage;
use App\Models\Invoice;
use App\Models\WaMessage;

class SendReminderToInvoice
{
    public function __construct(private readonly TemplateRenderer $renderer) {}

    /**
     * Buat pesan untuk satu invoice. Tanpa $force, invoice yang sudah kirim
     * `sent` hari ini dilewati (anti-spam) — dipakai cron.
     */
    public function run(Invoice $invoice, bool $force = false): bool
    {
        $customer = $invoice->customer;
        $phone = $customer->phone;

        if (! $phone || ! $force && $this->sentToday($invoice)) {
            return false;
        }

        $wa = WaMessage::create([
            'invoice_id' => $invoice->id,
            'customer_id' => $customer->id,
            'phone' => $phone,
            'message' => $this->renderer->render($invoice),
            'status' => 'queued',
        ]);

        dispatch(new SendWaMessage($wa));

        return true;
    }

    public function sentToday(Invoice $invoice): bool
    {
        return WaMessage::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', 'sent')
            ->whereDate('sent_at', today())
            ->exists();
    }
}
