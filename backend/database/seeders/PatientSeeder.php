<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = DB::table('hospitals')->pluck('id')->toArray();

        $firstNames = ['Ahmad','Budi','Citra','Dewi','Eko','Fitri','Galih','Hana','Irwan','Joko',
                       'Kartika','Lukman','Maya','Nanang','Octa','Putra','Rina','Slamet','Tina','Umar',
                       'Vina','Wahyu','Xena','Yusuf','Zahra','Aditya','Bella','Cahyo','Dina','Erlina',
                       'Fajar','Gina','Hendra','Ika','Jefri','Kirana','Luthfi','Mira','Nova','Ovan'];
        $lastNames  = ['Santoso','Rahayu','Prasetyo','Handayani','Wicaksono','Lestari','Cahyono',
                       'Susilo','Dewi','Hakim','Sari','Setiawan','Firmansyah','Wijaya','Agustina',
                       'Riyadi','Kurniawati','Faruq','Pratiwi','Nugroho','Gunawan','Permatasari'];
        $addresses  = ['Jl. Sudirman No.%d, Jakarta','Jl. Thamrin No.%d, Jakarta',
                       'Jl. Gatot Subroto No.%d, Jakarta','Jl. Raya Bogor No.%d, Depok',
                       'Jl. Merdeka No.%d, Bandung','Jl. Pemuda No.%d, Semarang',
                       'Jl. Pahlawan No.%d, Surabaya','Jl. Ahmad Yani No.%d, Medan'];
        $bloodTypes = ['A','B','AB','O'];
        $genders    = ['male','female'];

        $rows = [];
        $counter = 1;

        foreach ($hospitals as $hi => $hid) {
            $patientCount = rand(12, 18); // ~12-18 patients per hospital => 50-100 total
            for ($p = 0; $p < $patientCount; $p++) {
                $fn = $firstNames[array_rand($firstNames)];
                $ln = $lastNames[array_rand($lastNames)];
                $rows[] = [
                    'hospital_id'          => $hid,
                    'medical_record_number'=> 'RM-' . str_pad($counter++, 6, '0', STR_PAD_LEFT),
                    'name'                 => $fn . ' ' . $ln,
                    'dob'                  => now()->subYears(rand(5, 75))->subDays(rand(0, 364))->toDateString(),
                    'gender'               => $genders[array_rand($genders)],
                    'address'              => sprintf($addresses[array_rand($addresses)], rand(1, 99)),
                    'phone'                => '08' . rand(10, 99) . rand(10000000, 99999999),
                    'blood_type'           => $bloodTypes[array_rand($bloodTypes)],
                    'created_at'           => now()->subDays(rand(1, 365)),
                    'updated_at'           => now(),
                ];
            }
        }

        DB::table('patients')->insert($rows);
    }
}
