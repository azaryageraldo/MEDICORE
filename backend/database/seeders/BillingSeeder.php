<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillingSeeder extends Seeder
{
    public function run(): void
    {
        $paymentMethods = ['Cash', 'Transfer Bank', 'Kartu Debit', 'BPJS', 'Asuransi Swasta'];
        $statuses       = ['paid', 'unpaid', 'partial'];

        $appointments = DB::table('appointments')
            ->where('status', 'completed')
            ->get();

        foreach ($appointments as $appt) {
            $serviceItems = [
                ['description' => 'Biaya Konsultasi Dokter', 'amount' => rand(50, 200) * 1000],
                ['description' => 'Biaya Pemeriksaan Fisik', 'amount' => rand(20, 80) * 1000],
            ];

            // optionally add lab / medicine cost
            if (rand(0, 1)) {
                $serviceItems[] = ['description' => 'Biaya Laboratorium', 'amount' => rand(50, 300) * 1000];
            }
            if (rand(0, 1)) {
                $serviceItems[] = ['description' => 'Biaya Obat-Obatan', 'amount' => rand(30, 150) * 1000];
            }

            $total   = array_sum(array_column($serviceItems, 'amount'));
            $status  = $statuses[array_rand($statuses)];
            $paidAt  = $status === 'paid' ? $appt->appointment_date : null;

            $billingId = DB::table('billings')->insertGetId([
                'hospital_id'    => $appt->hospital_id,
                'patient_id'     => $appt->patient_id,
                'appointment_id' => $appt->id,
                'total_amount'   => $total,
                'status'         => $status,
                'payment_method' => $status !== 'unpaid' ? $paymentMethods[array_rand($paymentMethods)] : null,
                'paid_at'        => $paidAt,
                'created_at'     => $appt->appointment_date,
                'updated_at'     => $appt->appointment_date,
            ]);

            $items = [];
            foreach ($serviceItems as $item) {
                $items[] = [
                    'billing_id'  => $billingId,
                    'description' => $item['description'],
                    'amount'      => $item['amount'],
                    'created_at'  => $appt->appointment_date,
                    'updated_at'  => $appt->appointment_date,
                ];
            }
            DB::table('billing_items')->insert($items);
        }
    }
}
