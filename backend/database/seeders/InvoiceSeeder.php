<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            'Tagihan Biaya Langganan Bulanan',
            'Tagihan Paket SaaS Triwulan',
            'Pembayaran Lisensi Tahunan',
            'Biaya Setup & Implementasi',
            'Tagihan Perpanjang Kontrak',
        ];
        $statuses  = ['paid', 'paid', 'unpaid', 'pending_verification'];
        $hospitals = DB::table('hospitals')->pluck('id')->toArray();

        $rows = [];
        foreach ($hospitals as $hid) {
            $count = rand(3, 6);
            for ($i = 0; $i < $count; $i++) {
                $dueDate = now()->subDays(rand(-30, 90));
                $status  = $statuses[array_rand($statuses)];
                $rows[] = [
                    'hospital_id'  => $hid,
                    'amount'       => rand(5, 50) * 100000,
                    'description'  => $descriptions[array_rand($descriptions)],
                    'due_date'     => $dueDate->toDateString(),
                    'proof_path'   => $status !== 'unpaid' ? 'proof/bukti_tf_' . rand(1000, 9999) . '.jpg' : null,
                    'status'       => $status,
                    'verified_at'  => $status === 'paid' ? $dueDate->addDays(rand(0, 5)) : null,
                    'created_at'   => now()->subDays(rand(5, 120)),
                    'updated_at'   => now(),
                ];
            }
        }

        DB::table('invoices')->insert($rows);
    }
}
