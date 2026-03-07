<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->insert([
            // Super Admin
            [
                'hospital_id' => null,
                'name' => 'Super Administrator',
                'email' => 'superadmin@medicore.com',
                'password' => Hash::make('password123'),
                'role' => 'super_admin',
                'specialization' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Admin RS 1
            [
                'hospital_id' => 1,
                'name' => 'Admin RS Sehat Selalu',
                'email' => 'admin@rssehatselalu.com',
                'password' => Hash::make('password123'),
                'role' => 'admin_rs',
                'specialization' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Dokter RS 1
            [
                'hospital_id' => 1,
                'name' => 'Dr. Andi Budi, Sp.PD',
                'email' => 'dr.andi@rssehatselalu.com',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'Penyakit Dalam',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'hospital_id' => 1,
                'name' => 'Dr. Siti Aminah, Sp.A',
                'email' => 'dr.siti@rssehatselalu.com',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'Anak',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Perawat RS 1
            [
                'hospital_id' => 1,
                'name' => 'Suster Rina',
                'email' => 'rina@rssehatselalu.com',
                'password' => Hash::make('password123'),
                'role' => 'nurse',
                'specialization' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Kasir RS 1
            [
                'hospital_id' => 1,
                'name' => 'Budi Kasir',
                'email' => 'kasir@rssehatselalu.com',
                'password' => Hash::make('password123'),
                'role' => 'cashier',
                'specialization' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
