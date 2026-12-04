<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Data dummy dashboard (plan-03) — idempoten: lewati invoice bila sudah ada. */
    public function run(): void
    {
        $packages = [
            '10' => Package::firstOrCreate(['name' => 'Family 10 Mbps'], ['speed' => '10 Mbps', 'price' => 100000]),
            '20' => Package::firstOrCreate(['name' => 'Home 20 Mbps'], ['speed' => '20 Mbps', 'price' => 200000]),
            '30' => Package::firstOrCreate(['name' => 'Home 30 Mbps'], ['speed' => '30 Mbps', 'price' => 250000]),
            '50' => Package::firstOrCreate(['name' => 'Family 50 Mbps'], ['speed' => '50 Mbps', 'price' => 250000]),
        ];

        // Selalu jalan (idempoten) supaya alur verifikasi pendaftaran bisa dicek tanpa reset data.
        $this->seedRegistrations($packages);

        if (Invoice::exists()) {
            return;
        }

        $admin = User::firstOrCreate(
            ['phone' => '6281288888888'],
            ['name' => 'Abdul Wahid', 'password' => 'rahasia-admin', 'role' => 'admin', 'phone_verified_at' => now()],
        );
        $admin->update(['name' => 'Abdul Wahid']);

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $seq = [];

        /** @return string nomor invoice berurutan per bulan */
        $number = function (string $month) use (&$seq): string {
            $seq[$month] ??= 1;

            return 'INV-'.$month.'-'.str_pad((string) $seq[$month]++, 3, '0', STR_PAD_LEFT);
        };

        $currentPeriod = fn (string $due): array => [
            'period_start' => $monthStart->toDateString(),
            'period_end' => $monthEnd->toDateString(),
            'due_date' => $due,
        ];

        $createCustomer = function (string $name, string $phone, string $speed, string $status, ?string $startDate = null) use ($packages): Customer {
            $user = User::create([
                'name' => $name,
                'phone' => $phone,
                'role' => 'customer',
                'password' => 'rahasia123',
                'phone_verified_at' => now(),
            ]);

            return Customer::create([
                'user_id' => $user->id,
                'package_id' => $packages[$speed]->id,
                'phone' => $phone,
                'address' => "Jl. Contoh No. {$user->id}",
                'status' => $status,
                'approved_at' => now(),
                'installed_at' => $startDate ? now() : null,
                'start_date' => $startDate ? now()->startOfMonth() : null,
            ]);
        };

        // 7 pelanggan kartu "Belum Dibayar" + verifikasi (mockup figcraft)
        $plus = fn (string $name, string $phone, string $speed, int $amount, string $status, string $due): Customer => tap(
            $createCustomer($name, $phone, $speed, 'active', 'yes'),
            function (Customer $c) use ($amount, $status, $due, $currentPeriod, $monthStart, $number): void {
                Invoice::create([
                    ...$currentPeriod($due),
                    'customer_id' => $c->id,
                    'number' => $number($monthStart->format('Ym')),
                    'amount' => $amount,
                    'status' => $status,
                ]);
            },
        );

        $andi = $plus('Andi Wijaya', '6281234567890', '20', 150000, 'unpaid', now()->startOfMonth());
        $sari = $plus('Sari Melati', '6281322334455', '50', 250000, 'pending_verification', now()->startOfMonth());
        $joko = $plus('Joko Susilo', '6281190901122', '10', 200000, 'unpaid', now()->endOfMonth());
        $plus('Rina Kartika', '6281277889900', '20', 150000, 'unpaid', now()->endOfMonth());
        $dewa = $plus('Dewa Putra', '6281544556677', '30', 250000, 'unpaid', now()->startOfMonth()->addDay());
        $iwan = $plus('Iwan Setiawan', '6281788877665', '20', 150000, 'pending_verification', now()->addMonth()->startOfMonth());
        $plus('Nia Ramadhani', '6281988877664', '10', 100000, 'pending_verification', now()->addMonth()->startOfMonth());

        // Bukti transfer menunggu verifikasi (Verification Queue)
        foreach ([[$sari, 250000], [$iwan, 150000]] as [$c, $amount]) {
            Payment::create([
                'invoice_id' => $c->invoices()->first()->id,
                'method' => 'transfer',
                'amount' => $amount,
                'proof_path' => 'proofs/dummy-'.$c->id.'.jpg',
                'status' => 'pending_verification',
                'submitted_at' => now()->subDay(),
            ]);
        }
        $nia = Customer::where('user_id', User::where('phone', '6281988877664')->first()->id)->first();
        Payment::create([
            'invoice_id' => $nia->invoices()->first()->id,
            'method' => 'transfer',
            'amount' => 100000,
            'proof_path' => 'proofs/dummy-'.$nia->id.'.jpg',
            'status' => 'pending_verification',
            'submitted_at' => now()->subDay(),
        ]);

        // Riwayat telat 3 bulan (Frequent Late Payers): Andi 4x, Dewa 3x, Joko 3x
        $lateHistory = [
            [$andi, [100000, 100000, 100000]],
            [$dewa, [150000, 150000]],
            [$joko, [100000, 100000, 100000]],
        ];
        foreach ($lateHistory as [$customer, $amounts]) {
            foreach ($amounts as $i => $amount) {
                $start = now()->subMonths($i + 1)->startOfMonth();
                Invoice::create([
                    'customer_id' => $customer->id,
                    'number' => $number($start->format('Ym')),
                    'period_start' => $start->toDateString(),
                    'period_end' => $start->copy()->endOfMonth()->toDateString(),
                    'amount' => $amount,
                    'due_date' => $start->copy()->addDays(7)->toDateString(),
                    'status' => 'unpaid',
                ]);
            }
        }

        // 17 pelanggan aktif lain, invoice bulan ini lunas → revenue 4.850.000
        $names = [
            'Agus Prasetyo', 'Bambang Susilo', 'Citra Lestari', 'Dedi Kurniawan', 'Eko Saputra',
            'Fitri Handayani', 'Gunawan Saputra', 'Hendra Gunawan', 'Indah Permatasari', 'Joko Santoso',
            'Kartika Dewi', 'Lukman Hakim', 'Maya Anggraini', 'Nanda Wijaya', 'Oki Ramadhan',
            'Putri Ayu', 'Rudi Hartono',
        ];
        $amounts = collect([250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 370000, 370000, 370000, 370000, 370000]); // 12x250k + 5x370k = 4.850.000
        foreach (array_map(null, $names, $amounts->all()) as [$name, $amount]) {
            $c = $createCustomer($name, '62855'.random_int(10000000, 99999999), '20', 'active', 'yes');
            Invoice::create([
                ...$currentPeriod($monthEnd->toDateString()),
                'customer_id' => $c->id,
                'number' => $number($monthStart->format('Ym')),
                'amount' => $amount,
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        // Pendapatan bulan lalu → delta +12.4% (sesuai mockup mobile)
        $lastStart = now()->subMonth()->startOfMonth();
        $lastEnd = now()->subMonth()->endOfMonth();
        $nov = [250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 250000, 565000]; // 15x250k + 565k = 4.315.000
        foreach (Customer::where('status', 'active')->orderBy('id')->limit(16)->get() as $i => $c) {
            Invoice::create([
                'customer_id' => $c->id,
                'number' => $number($lastStart->format('Ym')),
                'period_start' => $lastStart->toDateString(),
                'period_end' => $lastEnd->toDateString(),
                'amount' => $nov[$i],
                'due_date' => $lastStart->copy()->addDay()->toDateString(),
                'status' => 'paid',
                'paid_at' => $lastStart->copy()->addDays(5),
            ]);
        }

        Setting::updateOrCreate(['key' => 'business_name'], ['value' => 'Arie Net']);
        Setting::updateOrCreate(['key' => 'bank_name'], ['value' => 'Bank BCA']);
        Setting::updateOrCreate(['key' => 'bank_account_no'], ['value' => '1234567890']);
        Setting::updateOrCreate(['key' => 'bank_account_holder'], ['value' => 'Arie Net']);
        Setting::updateOrCreate(['key' => 'midtrans_fee'], ['value' => '5500']);
        Setting::updateOrCreate(['key' => 'wa_template_tagihan'], ['value' => 'Halo {nama}, tagihan internet Anda {no_invoice} sebesar Rp{nominal} jatuh tempo {jatuh_tempo}. Mohon segera bayar. Terima kasih - Arie Net']);
        Setting::updateOrCreate(['key' => 'wa_send_time'], ['value' => '08:00']);
        Setting::updateOrCreate(['key' => 'wa_reminders_enabled'], ['value' => '1']);

        $this->seedManualTransfers();
    }

    /**
     * Pendaftar dummy untuk menguji halaman verifikasi pendaftaran (plan-02).
     *
     * @param  array<string, Package>  $packages
     */
    private function seedRegistrations(array $packages): void
    {
        $rows = [
            ['Dian Permata', '6285710000001', '20', 'pending', 'Jl. Cihampelas No. 45, Bandung', -6.8971, 107.6042, 'Rumah cat putih, dekat warung Bu Ani'],
            ['Rizky Maulana', '6285710000002', '10', 'pending', 'Jl. Sukajadi No. 12, Bandung', -6.8905, 107.5907, 'Minta dipasang sore hari'],
            ['Siti Aminah', '6285710000003', '30', 'pending', 'Jl. Dago Atas No. 8, Bandung', -6.8850, 107.6135, null],
            ['Bayu Nugroho', '6285710000004', '50', 'pending', 'Jl. Buah Batu No. 210, Bandung', -6.9410, 107.6260, 'Rumah 2 lantai, titik modem di lantai 1'],
            ['Fitriani Putri', '6285710000005', '20', 'approved', 'Jl. Setiabudi No. 77, Bandung', -6.8690, 107.5960, 'Sudah disetujui, menunggu pemasangan'],
            ['Hendra Wijaya', '6285710000006', '10', 'rejected', 'Jl. Raya Lembang No. 300, Bandung Barat', -6.8120, 107.6170, null],
        ];

        foreach ($rows as [$name, $phone, $speed, $status, $address, $latitude, $longitude, $notes]) {
            $user = User::firstOrCreate(
                ['phone' => $phone],
                ['name' => $name, 'role' => 'customer', 'phone_verified_at' => now()],
            );

            Customer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'package_id' => $packages[$speed]->id,
                    'phone' => $phone,
                    'address' => $address,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'status' => $status,
                    'notes' => $notes,
                    'approved_at' => $status === 'approved' ? now() : null,
                    'reject_reason' => $status === 'rejected' ? 'Di luar area jangkauan (lebih dari 3 km dari kantor)' : null,
                    'install_token' => $status === 'approved' ? Str::random(32) : null,
                ],
            );
        }
    }

    /**
     * Pembayaran transfer manual dummy menunggu verifikasi (plan-14).
     *
     * Dipanggil di akhir run() supaya invoice sudah tersedia. Idempoten penuh:
     * target total pending transfer = 5; kalau sudah tercapai, seeder hanya
     * memastikan file bukti ada (tidak menambah baris/file baru).
     */
    private function seedManualTransfers(): void
    {
        $target = 5;
        $taken = Payment::where('method', 'transfer')->where('status', 'pending_verification');
        $existing = (clone $taken)->count();

        if ($existing < $target) {
            $invoices = Invoice::with('customer.user')
                ->whereIn('status', ['unpaid', 'pending_verification'])
                ->whereNotIn('id', (clone $taken)->pluck('invoice_id'))
                ->orderBy('customer_id')
                ->orderByDesc('period_start')
                ->get()
                ->unique('customer_id')
                ->take($target - $existing);

            foreach ($invoices as $invoice) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'method' => 'transfer',
                    'amount' => $invoice->amount,
                    'proof_path' => "proofs/dummy-tf-{$invoice->id}.jpg",
                    'status' => 'pending_verification',
                    'submitted_at' => now()->subHours(random_int(1, 48)),
                ]);
            }
        }

        foreach (Payment::where('method', 'transfer')->where('status', 'pending_verification')->with('invoice')->get() as $payment) {
            $this->writeProofImage($payment->invoice);
        }
    }

    /** Gambar bukti dummy (GD bawaan) — dibuat sekali di disk local, dilewati bila file sudah ada. */
    private function writeProofImage(Invoice $invoice): void
    {
        $proof = "proofs/dummy-tf-{$invoice->id}.jpg";
        $disk = Storage::disk('local');

        if ($disk->exists($proof)) {
            return;
        }

        $disk->makeDirectory('proofs');

        $image = imagecreatetruecolor(640, 360);
        $background = imagecolorallocate($image, 241, 245, 249);
        $border = imagecolorallocate($image, 42, 58, 92);
        $ink = imagecolorallocate($image, 30, 41, 59);
        imagefilledrectangle($image, 0, 0, 640, 360, $background);
        imagerectangle($image, 16, 16, 624, 344, $border);

        $customer = $invoice->customer?->user?->name ?? 'Pelanggan';
        $lines = [
            'BUKTI TRANSFER DUMMY',
            '',
            'Nama: '.$customer,
            'Nomor Tagihan: '.$invoice->number,
            'Nominal: Rp '.number_format($invoice->amount, 0, ',', '.'),
            'Periode: '.($invoice->period_start?->format('F Y') ?? '-'),
            '',
            'Bank BCA a.n. Arie Net',
        ];

        $y = 48;
        foreach ($lines as $line) {
            imagestring($image, 5, 48, $y, $line, $ink);
            $y += 30;
        }

        imagejpeg($image, $disk->path($proof), 85);
        imagedestroy($image);
    }
}
