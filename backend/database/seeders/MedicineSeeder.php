<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('medicines')->insert([
            [
                'hospital_id' => 1,
                'name' => 'Paracetamol 500mg',
                'description' => 'Obat penurun panas dan pereda nyeri',
                'price' => 5000.00,
                'stock' => 1000,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'hospital_id' => 1,
                'name' => 'Amoxicillin 500mg',
                'description' => 'Antibiotik untuk infeksi bakteri',
                'price' => 15000.00,
                'stock' => 500,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'hospital_id' => 1,
                'name' => 'Omeprazole 20mg',
                'description' => 'Obat untuk asam lambung',
                'price' => 20000.00,
                'stock' => 800,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
