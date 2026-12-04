<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Setting;

class TemplateRenderer
{
    /** Default template bila Setting belum diisi. */
    public const DEFAULT_TEMPLATE = 'Halo {nama}, tagihan internet Anda {no_invoice} sebesar Rp{nominal} jatuh tempo {jatuh_tempo}. Mohon segera bayar. Terima kasih - Arie Net';

    public function render(Invoice $invoice): string
    {
        $template = Setting::get('wa_template_tagihan') ?? self::DEFAULT_TEMPLATE;
        $replaces = [
            '{nama}' => $invoice->customer->user?->name ?? 'Pelanggan',
            '{no_invoice}' => $invoice->number,
            '{nominal}' => number_format($invoice->amount, 0, ',', '.'),
            '{jatuh_tempo}' => $invoice->due_date?->format('d/m/Y') ?? '-',
        ];

        return strtr($template, $replaces);
    }
}
