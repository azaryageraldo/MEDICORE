<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = DB::table('hospitals')->pluck('id')->toArray();
        $statuses  = ['scheduled', 'in_progress', 'completed', 'cancelled'];

        $rows = [];
        $queueCounters = [];

        foreach ($hospitals as $hid) {
            $patients = DB::table('patients')->where('hospital_id', $hid)->pluck('id')->toArray();
            $doctors  = DB::table('users')
                ->where('hospital_id', $hid)
                ->where('role', 'doctor')
                ->pluck('id')
                ->toArray();

            if (empty($patients) || empty($doctors)) continue;

            $count = rand(15, 20);
            for ($i = 0; $i < $count; $i++) {
                $daysOffset = rand(-60, 14);
                $docId      = $doctors[array_rand($doctors)];
                $qKey       = "{$hid}_{$docId}";
                $queueCounters[$qKey] = ($queueCounters[$qKey] ?? 0) + 1;

                $pastStatuses = ['completed', 'cancelled'];
                $status = $daysOffset < -1
                    ? $pastStatuses[array_rand($pastStatuses)]
                    : ($daysOffset < 0 ? 'in_progress' : 'scheduled');


                $rows[] = [
                    'hospital_id'      => $hid,
                    'patient_id'       => $patients[array_rand($patients)],
                    'doctor_id'        => $docId,
                    'appointment_date' => now()->addDays($daysOffset)->setTime(rand(8, 15), rand(0, 3) * 15),
                    'queue_number'     => $queueCounters[$qKey],
                    'status'           => $status,
                    'created_at'       => now()->addDays($daysOffset - 2),
                    'updated_at'       => now()->addDays($daysOffset),
                ];
            }
        }

        DB::table('appointments')->insert($rows);
    }
}
