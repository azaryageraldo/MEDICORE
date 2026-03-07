<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('patients')->insert([
            [
                'hospital_id' => 1,
                'medical_record_number' => 'RM-000001',
                'name' => 'Ahmad Fathan',
                'dob' => '1990-05-15',
                'gender' => 'male',
                'address' => 'Jl. Sudirman No. 45, Jakarta',
                'phone' => '081234567890',
                'blood_type' => 'O',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'hospital_id' => 1,
                'medical_record_number' => 'RM-000002',
                'name' => 'Dewi Lestari',
                'dob' => '1985-08-20',
                'gender' => 'female',
                'address' => 'Jl. Thamrin No. 12, Jakarta',
                'phone' => '081987654321',
                'blood_type' => 'AB',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
