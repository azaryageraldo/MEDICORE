<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        $serviceTypes = [
            'Paket Dasar SaaS', 'Paket Standar SaaS', 'Paket Premium SaaS',
            'Modul EMR Lengkap', 'Modul Farmasi', 'Modul Billing Terintegrasi',
        ];
        $statuses  = ['active', 'active', 'active', 'expired', 'terminated'];

        $hospitals = DB::table('hospitals')->pluck('id')->toArray();

        $rows = [];
        foreach ($hospitals as $hid) {
            $numContracts = rand(1, 3);
            for ($c = 0; $c < $numContracts; $c++) {
                $months    = [6, 12, 24][array_rand([6, 12, 24])];
                $startDate = now()->subMonths(rand(0, 18))->startOfMonth();
                $endDate   = $startDate->copy()->addMonths($months);
                $status    = $statuses[array_rand($statuses)];

                $rows[] = [
                    'hospital_id'    => $hid,
                    'service_type'   => $serviceTypes[array_rand($serviceTypes)],
                    'duration_months'=> $months,
                    'start_date'     => $startDate->toDateString(),
                    'end_date'       => $endDate->toDateString(),
                    'document_path'  => null,
                    'notes'          => 'Kontrak ke-' . ($c + 1) . ' dengan durasi ' . $months . ' bulan',
                    'status'         => now()->gt($endDate) ? 'expired' : $status,
                    'created_at'     => $startDate->subDays(7),
                    'updated_at'     => now(),
                ];
            }
        }

        DB::table('contracts')->insert($rows);
    }
}
