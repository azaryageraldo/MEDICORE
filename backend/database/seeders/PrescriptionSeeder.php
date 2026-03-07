<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrescriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prescriptionId = DB::table('prescriptions')->insertGetId([
            'medical_record_id' => 1,
            'status' => 'dispensed',
            'notes' => 'Harus diminum sesudah makan',
            'created_at' => now()->subDays(1),
            'updated_at' => now()->subDays(1),
        ]);

        DB::table('prescription_items')->insert([
            [
                'prescription_id' => $prescriptionId,
                'medicine_id' => 1, // Paracetamol
                'quantity' => 10,
                'dosage' => '3 x sehari 1 tablet',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
            [
                'prescription_id' => $prescriptionId,
                'medicine_id' => 2, // Amoxicillin
                'quantity' => 15,
                'dosage' => '3 x sehari 1 tablet, habiskan',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ]
        ]);
    }
}
