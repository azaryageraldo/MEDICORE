<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HospitalSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = [
            ['name' => 'RS Umum Pusat Nasional',    'email' => 'contact@rspn.com',     'phone' => '021-5551001', 'address' => 'Jl. Diponegoro No. 71, Jakarta Pusat',       'domain' => 'rspn.medicore.id',       'status' => 'active'],
            ['name' => 'RS Sehat Selalu',            'email' => 'info@rssehat.com',     'phone' => '021-5551002', 'address' => 'Jl. Kesehatan No. 123, Jakarta Selatan',     'domain' => 'rssehat.medicore.id',    'status' => 'active'],
            ['name' => 'Klinik Medika Utama',        'email' => 'info@klinikmedika.com','phone' => '022-5551003', 'address' => 'Jl. Raya Bogor KM 30, Depok',               'domain' => 'klinikmedika.medicore.id','status' => 'active'],
            ['name' => 'RS Harapan Bangsa',          'email' => 'admin@rshb.com',       'phone' => '024-5551004', 'address' => 'Jl. Pemuda No. 10, Semarang',               'domain' => 'rshb.medicore.id',       'status' => 'active'],
            ['name' => 'RS Bhakti Husada',           'email' => 'info@rsbh.com',        'phone' => '031-5551005', 'address' => 'Jl. Raya Darmo No. 55, Surabaya',          'domain' => 'rsbh.medicore.id',       'status' => 'active'],
            ['name' => 'Klinik Bunda Sehat',         'email' => 'hello@kbs.com',        'phone' => '022-5551006', 'address' => 'Jl. Asia Afrika No. 8, Bandung',           'domain' => 'kbs.medicore.id',        'status' => 'active'],
            ['name' => 'RS Prima Husada',            'email' => 'cs@rsph.com',          'phone' => '0751-55107', 'address' => 'Jl. Sudirman No. 22, Padang',               'domain' => 'rsph.medicore.id',       'status' => 'inactive'],
            ['name' => 'RS Putra Samudra',           'email' => 'info@rsps.com',        'phone' => '0561-55108', 'address' => 'Jl. A. Yani No. 50, Pontianak',             'domain' => 'rsps.medicore.id',       'status' => 'suspended'],
        ];

        $rows = [];
        foreach ($hospitals as $h) {
            $rows[] = array_merge($h, ['logo' => null, 'created_at' => now()->subDays(rand(30, 365)), 'updated_at' => now()]);
        }

        DB::table('hospitals')->insert($rows);
    }
}
