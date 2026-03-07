<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicalRecordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('medical_records')->insert([
            [
                'hospital_id' => 1,
                'patient_id' => 2,
                'doctor_id' => 4,
                'appointment_id' => 2,
                'initial_complaint' => 'Demam tinggi selama 3 hari, disertai batuk',
                'diagnosis' => 'Infeksi Saluran Pernapasan Akut (ISPA)',
                'action_taken' => 'Pemeriksaan fisik, pemberian resep obat',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ],
        ]);
    }
}
