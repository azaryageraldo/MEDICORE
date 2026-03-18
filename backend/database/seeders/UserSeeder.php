<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals = DB::table('hospitals')->pluck('id')->toArray();

        $names = [
            'Budi Santoso','Dewi Rahayu','Eko Prasetyo','Fitri Handayani','Galih Wicaksono',
            'Hana Lestari','Irwan Cahyono','Joko Susilo','Kartika Dewi','Lukman Hakim',
            'Maya Sari','Nanang Setiawan','Oki Firmansyah','Putra Wijaya','Rina Agustina',
            'Slamet Riyadi','Tina Kurniawati','Umar Faruq','Vina Pratiwi','Wahyu Nugroho',
            'Hendra Gunawan','Ika Permatasari','Jefri Kurniawan','Kirana Ayu','Luthfi Rahman',
        ];

        $specs = ['Penyakit Dalam','Anak','Kardiologi','Neurologi','Ortopedi',
                  'THT','Mata','Kulit','Gigi','Bedah Umum'];

        $rows = [
            // Super Admin
            [
                'hospital_id' => null, 'name' => 'Super Administrator',
                'email'       => 'superadmin@medicore.com',
                'password'    => Hash::make('password123'),
                'role'        => 'super_admin', 'specialization' => null,
                'phone'       => '08111000001', 'is_active' => true,
                'created_at'  => now(), 'updated_at' => now(),
            ],
        ];

        $emailIdx = 2;
        foreach ($hospitals as $hid) {
            // Admin RS
            $rows[] = [
                'hospital_id'    => $hid,
                'name'           => 'Admin RS ' . $hid,
                'email'          => "admin{$hid}@medicore.com",
                'password'       => Hash::make('password123'),
                'role'           => 'admin_rs',
                'specialization' => null,
                'phone'          => '0811100' . str_pad($emailIdx++, 4, '0', STR_PAD_LEFT),
                'is_active'      => true,
                'created_at'     => now()->subDays(rand(10, 90)),
                'updated_at'     => now(),
            ];

            // 3 Dokter per RS
            foreach (array_slice($specs, 0, 3) as $i => $spec) {
                $rows[] = [
                    'hospital_id'    => $hid,
                    'name'           => 'Dr. ' . $names[$i % count($names)] . ' ' . $spec,
                    'email'          => "doctor{$hid}.{$i}@medicore.com",
                    'password'       => Hash::make('password123'),
                    'role'           => 'doctor',
                    'specialization' => $spec,
                    'phone'          => '0811100' . str_pad($emailIdx++, 4, '0', STR_PAD_LEFT),
                    'is_active'      => true,
                    'created_at'     => now()->subDays(rand(10, 90)),
                    'updated_at'     => now(),
                ];
            }

            // 2 Perawat per RS
            for ($i = 0; $i < 2; $i++) {
                $rows[] = [
                    'hospital_id'    => $hid,
                    'name'           => 'Suster ' . $names[($i + 5) % count($names)],
                    'email'          => "nurse{$hid}.{$i}@medicore.com",
                    'password'       => Hash::make('password123'),
                    'role'           => 'nurse',
                    'specialization' => null,
                    'phone'          => '0811100' . str_pad($emailIdx++, 4, '0', STR_PAD_LEFT),
                    'is_active'      => true,
                    'created_at'     => now()->subDays(rand(10, 90)),
                    'updated_at'     => now(),
                ];
            }

            // 1 Kasir per RS
            $rows[] = [
                'hospital_id'    => $hid,
                'name'           => 'Kasir ' . $names[($hid + 10) % count($names)],
                'email'          => "kasir{$hid}@medicore.com",
                'password'       => Hash::make('password123'),
                'role'           => 'cashier',
                'specialization' => null,
                'phone'          => '0811100' . str_pad($emailIdx++, 4, '0', STR_PAD_LEFT),
                'is_active'      => true,
                'created_at'     => now()->subDays(rand(10, 90)),
                'updated_at'     => now(),
            ];
        }

        DB::table('users')->insert($rows);
    }
}
