<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        $actions = [
            ['action' => 'login',          'desc' => 'User berhasil masuk ke sistem'],
            ['action' => 'logout',         'desc' => 'User keluar dari sistem'],
            ['action' => 'create_patient', 'desc' => 'Menambahkan data pasien baru'],
            ['action' => 'update_patient', 'desc' => 'Memperbarui data pasien'],
            ['action' => 'create_appointment','desc' => 'Membuat janji temu baru'],
            ['action' => 'complete_appointment','desc' => 'Menyelesaikan janji temu'],
            ['action' => 'create_medical_record','desc' => 'Membuat rekam medis baru'],
            ['action' => 'create_prescription','desc' => 'Membuat resep obat'],
            ['action' => 'create_billing', 'desc' => 'Membuat tagihan pasien baru'],
            ['action' => 'update_billing', 'desc' => 'Memperbarui status pembayaran tagihan'],
            ['action' => 'add_medicine',   'desc' => 'Menambahkan stok obat baru'],
            ['action' => 'update_hospital','desc' => 'Mengubah data rumah sakit'],
        ];

        $users = DB::table('users')->select('id', 'hospital_id')->take(30)->get();
        $rows  = [];

        foreach ($users as $user) {
            $count = rand(3, 8);
            for ($i = 0; $i < $count; $i++) {
                $act = $actions[array_rand($actions)];
                $rows[] = [
                    'user_id'     => $user->id,
                    'hospital_id' => $user->hospital_id,
                    'action'      => $act['action'],
                    'model'       => 'User',
                    'model_id'    => rand(1, 50),
                    'description' => $act['desc'],
                    'ip_address'  => rand(10, 192) . '.' . rand(0, 255) . '.' . rand(0, 255) . '.' . rand(1, 254),
                    'created_at'  => now()->subDays(rand(0, 90))->subHours(rand(0, 23)),
                    'updated_at'  => now(),
                ];
            }
        }

        DB::table('activity_logs')->insert($rows);
    }
}
