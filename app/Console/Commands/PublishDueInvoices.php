<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:publish-due')]
#[Description('Terbitkan tagihan yang belum terbit bila mode terjadwal dan tanggal terbit sudah tercapai')]
class PublishDueInvoices extends Command
{
    public function handle(): int
    {
        if (Setting::get('invoice_publish_mode', 'manual') !== 'terjadwal') {
            $this->info('Publikasi tagihan mode manual, tidak ada yang diterbitkan otomatis.');

            return self::SUCCESS;
        }

        $publishDay = (int) (Setting::get('invoice_publish_day', '1') ?: '1');
        $now = now('Asia/Jakarta');

        if ($now->day < $publishDay) {
            $this->info("Belum tanggal terbit (tanggal {$publishDay}).");

            return self::SUCCESS;
        }

        $count = Invoice::whereNull('published_at')->update(['published_at' => now()]);

        $this->info("{$count} tagihan diterbitkan.");

        return self::SUCCESS;
    }
}
