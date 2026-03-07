<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $billingId = DB::table('billings')->insertGetId([
            'hospital_id' => 1,
            'patient_id' => 2,
            'appointment_id' => 2,
            'total_amount' => 325000.00,
            'status' => 'paid',
            'payment_method' => 'Debit Card',
            'paid_at' => now()->subDays(1)->addHours(2),
            'created_at' => now()->subDays(1),
            'updated_at' => now()->subDays(1)->addHours(2),
        ]);

        DB::table('billing_items')->insert([
            [
                'billing_id' => $billingId,
                'description' => 'Biaya Konsultasi Dokter Spesialis',
                'amount' => 150000.00,
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
            [
                'billing_id' => $billingId,
                'description' => 'Obat Paracetamol 500mg (10)',
                'amount' => 50000.00,
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
             [
                'billing_id' => $billingId,
                'description' => 'Obat Amoxicillin 500mg (15)',
                'amount' => 125000.00, // Misalkan 15 pcs * 15k, anggap ada diskon atau menyesuaikan stok
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ]
        ]);
        
        // Subscription Payment for Hospital
        DB::table('payments')->insert([
            'hospital_id' => 1,
            'amount' => 500000.00,
            'payment_method' => 'Bank Transfer',
            'status' => 'verified',
            'payment_date' => now()->subMonths(1),
            'created_at' => now()->subMonths(1),
            'updated_at' => now()->subMonths(1),
        ]);
    }
}
