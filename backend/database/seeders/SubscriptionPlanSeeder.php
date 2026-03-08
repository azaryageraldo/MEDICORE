<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SubscriptionPlan;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SubscriptionPlan::create([
            'name' => 'Medicore Full Package',
            'description' => 'Mencakup seluruh fitur dan pelayanan maksimal.',
            'badge' => 'ALL-IN-ONE',
            'price' => 500000,
            'period' => 'bulan',
            'features' => [
                'Manajemen Pasien',
                'Manajemen Dokter',
                'Manajemen Perawat',
                'Appointment System',
                'Rekam Medis Digital',
                'Farmasi & Manajemen Obat',
                'Billing & Pembayaran',
                'Dashboard Statistik',
                'Laporan Sistem',
                'Unlimited User',
                'Unlimited Pasien',
            ],
            'is_active' => true,
        ]);
    }
}
