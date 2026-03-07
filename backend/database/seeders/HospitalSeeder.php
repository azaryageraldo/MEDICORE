<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HospitalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('hospitals')->insert([
            [
                'is_premium' => true,
                'name' => 'Rumah Sakit Sehat Selalu',
                'address' => 'Jl. Kesehatan No. 123, Jakarta Selatan',
                'phone' => '021-5551234',
                'email' => 'contact@rssehatselalu.com',
                'subscription_active_until' => now()->addYear(),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'is_premium' => false,
                'name' => 'Klinik Medika Utama',
                'address' => 'Jl. Raya Bogor KM 30, Depok',
                'phone' => '021-5559876',
                'email' => 'info@klinikmedika.com',
                'subscription_active_until' => now()->addMonths(6),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}
