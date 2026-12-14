<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Kategori bawaan. Aman dijalankan di produksi (tidak menduplikasi).
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Hardware' => 'Komputer, laptop, monitor, dan perangkat keras lain',
            'Software' => 'Instalasi, error aplikasi, dan lisensi',
            'Jaringan' => 'Internet, Wi-Fi, kabel LAN, VPN, dan folder bersama',
            'Akun & Akses' => 'Email, kata sandi, dan hak akses aplikasi',
            'Printer' => 'Printer, scanner, dan mesin fotokopi',
        ];

        foreach ($categories as $name => $description) {
            Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
