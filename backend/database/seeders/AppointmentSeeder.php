<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppointmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('appointments')->insert([
            [
                'hospital_id' => 1,
                'patient_id' => 1,
                'doctor_id' => 3, // Dr. Andi Budi
                'appointment_date' => now()->addDays(1)->setTime(10, 0),
                'queue_number' => 1,
                'status' => 'scheduled',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'hospital_id' => 1,
                'patient_id' => 2,
                'doctor_id' => 4, // Dr. Siti Aminah
                'appointment_date' => now()->subDays(1)->setTime(14, 30),
                'queue_number' => 5,
                'status' => 'completed',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(1),
            ],
        ]);
    }
}
