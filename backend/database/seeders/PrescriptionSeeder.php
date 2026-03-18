<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PrescriptionSeeder extends Seeder
{
    public function run(): void
    {
        $notes       = ['Diminum sesudah makan','Sebelum tidur','Pada pagi hari saja','Habiskan obat'];
        $dosages     = ['1x1 tablet','2x1 tablet','3x1 tablet','2x2 tablet','1x1 kapsul'];
        $statuses    = ['pending','dispensed'];

        $medRecords  = DB::table('medical_records')->get();

        foreach ($medRecords as $mr) {
            $medicines = DB::table('medicines')
                ->where('hospital_id', $mr->hospital_id)
                ->pluck('id')
                ->toArray();

            if (empty($medicines)) continue;

            $prescId = DB::table('prescriptions')->insertGetId([
                'medical_record_id' => $mr->id,
                'status'            => $statuses[array_rand($statuses)],
                'notes'             => $notes[array_rand($notes)],
                'created_at'        => $mr->created_at,
                'updated_at'        => $mr->created_at,
            ]);

            $numMeds = rand(1, 3);
            $usedMeds = array_slice(array_unique(array_map(fn() => $medicines[array_rand($medicines)], range(0, 5))), 0, $numMeds);

            $items = [];
            foreach ($usedMeds as $medId) {
                $items[] = [
                    'prescription_id' => $prescId,
                    'medicine_id'     => $medId,
                    'quantity'        => rand(5, 30),
                    'dosage'          => $dosages[array_rand($dosages)],
                    'created_at'      => $mr->created_at,
                    'updated_at'      => $mr->created_at,
                ];
            }
            DB::table('prescription_items')->insert($items);
        }
    }
}
