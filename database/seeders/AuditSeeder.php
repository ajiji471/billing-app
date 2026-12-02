<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data uji visual audit — tidak ikut production. */
class AuditSeeder extends Seeder
{
    public function run(): void
    {
        $pkg = Package::first();

        $long = User::create([
            'name' => 'Pelanggan Dengan Nama Sangat Panjang Sekali Melebihi Batas Wajar Untuk Uji Potong Teks',
            'phone' => '6281234567899',
            'role' => 'customer',
            'phone_verified_at' => now(),
        ]);

        Customer::create([
            'user_id' => $long->id,
            'package_id' => $pkg->id,
            'phone' => '6281234567899',
            'address' => 'Jl. Raya Contoh Panjang No. 123 RT 05 RW 09 Kelurahan Sukamaju Kecamatan Cikarang Utara Kabupaten Bekasi Jawa Barat 17530',
            'status' => 'pending',
            'notes' => 'Catatan panjang untuk uji: minta pasang sebelum tanggal 20, rumah cat hijau di sebelah warung kopi, patokan gapura masuk gang.',
        ]);

        Customer::create([
            'package_id' => $pkg->id,
            'phone' => '6289876543210',
            'address' => 'Jl. Pendek Aja No. 1',
            'status' => 'approved',
            'install_token' => 'audit-token-approved',
        ]);
    }
}
