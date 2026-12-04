<?php

namespace App\Actions;

use App\Models\Invoice;

class SendRemindersToAll
{
    public function __construct(private readonly SendReminderToInvoice $send) {}

    /** @return int jumlah invoice yang diantrekan */
    public function run(bool $force = false): int
    {
        $invoices = Invoice::query()
            ->where('status', '!=', 'paid')
            ->with(['customer.user'])
            ->get();

        $sent = 0;

        foreach ($invoices as $invoice) {
            if ($this->send->run($invoice, $force)) {
                $sent++;
            }
        }

        return $sent;
    }
}
