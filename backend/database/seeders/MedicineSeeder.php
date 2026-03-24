<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $hospitals  = DB::table('hospitals')->pluck('id')->toArray();
        $categories = ['Analgesik','Antibiotik','Antihistamin','Antasida','Vitamin',
                       'Antihipertensi','Antidiabetik','Antiinflamasi','Dekongestan','Multivitamin'];
        $units      = ['Tablet','Kapsul','Sirup','Injeksi','Salep','Tetes'];

        $medicines = [
            ['name'=>'Paracetamol 500mg','cat'=>'Analgesik','price'=>5000],
            ['name'=>'Amoxicillin 500mg','cat'=>'Antibiotik','price'=>8000],
            ['name'=>'Ibuprofen 400mg','cat'=>'Antiinflamasi','price'=>6000],
            ['name'=>'Cetirizine 10mg','cat'=>'Antihistamin','price'=>7500],
            ['name'=>'Omeprazole 20mg','cat'=>'Antasida','price'=>9000],
            ['name'=>'Amlodipine 5mg','cat'=>'Antihipertensi','price'=>12000],
            ['name'=>'Metformin 500mg','cat'=>'Antidiabetik','price'=>10000],
            ['name'=>'Vitamin C 1000mg','cat'=>'Vitamin','price'=>4000],
            ['name'=>'Vitamin D 1000IU','cat'=>'Vitamin','price'=>15000],
            ['name'=>'Loratadine 10mg','cat'=>'Antihistamin','price'=>8500],
            ['name'=>'Simvastatin 20mg','cat'=>'Antihipertensi','price'=>13000],
            ['name'=>'Ciprofloxacin 500mg','cat'=>'Antibiotik','price'=>11000],
            ['name'=>'Ranitidine 150mg','cat'=>'Antasida','price'=>6500],
            ['name'=>'Dexamethasone 0.5mg','cat'=>'Antiinflamasi','price'=>5500],
            ['name'=>'Tremenza','cat'=>'Dekongestan','price'=>7000],
            ['name'=>'Neurobion 5000','cat'=>'Multivitamin','price'=>20000],
            ['name'=>'Fatigon Spirit','cat'=>'Multivitamin','price'=>18000],
            ['name'=>'Diclofenac 50mg','cat'=>'Antiinflamasi','price'=>7000],
            ['name'=>'Clindamycin 300mg','cat'=>'Antibiotik','price'=>14000],
            ['name'=>'Salbutamol 2mg','cat'=>'Dekongestan','price'=>9500],
        ];

        $rows = [];
        foreach ($hospitals as $hid) {
            foreach ($medicines as $m) {
                $rows[] = [
                    'hospital_id'    => $hid,
                    'name'           => $m['name'],
                    'category'       => $m['cat'],
                    'unit'           => $units[array_rand($units)],
                    'description'    => 'Obat ' . $m['cat'] . ' untuk meredakan gejala.',
                    'price'          => $m['price'],
                    'stock'          => rand(50, 500),
                    'minimum_stock'  => rand(10, 20),
                    'batch_number'   => 'BCH-' . strtoupper(bin2hex(random_bytes(3))),
                    'expired_date'   => now()->addMonths(rand(6, 24))->format('Y-m-d'),
                    'supplier'       => 'PBF Medika Sejahtera',
                    'created_at'     => now()->subDays(rand(10, 200)),
                    'updated_at'     => now(),
                ];
            }
        }

        DB::table('medicines')->insert($rows);
    }
}
