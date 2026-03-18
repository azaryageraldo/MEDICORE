<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DoctorScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $days    = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        $times   = [
            ['08:00','12:00'], ['09:00','13:00'], ['13:00','17:00'],
            ['14:00','18:00'], ['08:00','11:00'], ['10:00','14:00'],
        ];

        $doctors = DB::table('users')->where('role', 'doctor')->get();
        $rows    = [];

        foreach ($doctors as $doctor) {
            // Each doctor gets 2-3 schedule days
            $numDays  = rand(2, 3);
            $daySlots = array_rand(array_flip($days), $numDays);
            if (!is_array($daySlots)) $daySlots = [$daySlots];

            foreach ($daySlots as $day) {
                $time = $times[array_rand($times)];
                $rows[] = [
                    'hospital_id' => $doctor->hospital_id,
                    'doctor_id'   => $doctor->id,
                    'day'         => $day,
                    'start_time'  => $time[0],
                    'end_time'    => $time[1],
                    'max_patients'=> rand(10, 25),
                    'is_active'   => rand(0, 9) > 1, // 80% active
                    'created_at'  => now()->subDays(rand(5, 30)),
                    'updated_at'  => now(),
                ];
            }
        }

        DB::table('doctor_schedules')->insert($rows);
    }
}
