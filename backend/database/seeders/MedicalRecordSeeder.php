<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicalRecordSeeder extends Seeder
{
    public function run(): void
    {
        $complaints = [
            'Demam tinggi selama 3 hari, disertai batuk',
            'Sakit kepala berulang, mual dan pusing',
            'Nyeri dada sebelah kiri, sesak nafas',
            'Diare selama 2 hari, perut kembung',
            'Batuk berkepanjangan lebih dari 2 minggu',
            'Nyeri sendi lutut kiri, sulit berjalan',
            'Tekanan darah tinggi, leher kaku',
            'Gula darah tidak terkontrol, lemas',
            'Gatal-gatal seluruh tubuh, merah-merah',
            'Mata merah, berair dan gatal',
            'Pilek, hidung tersumbat, bersin',
            'Nyeri perut bagian kanan bawah',
        ];
        $diagnoses = [
            'Infeksi Saluran Pernapasan Akut (ISPA)',
            'Migrain kronik',
            'Penyakit Jantung Koroner (PJK)',
            'Gastroenteritis Akut',
            'TB Paru Aktif',
            'Osteoartritis Lutut',
            'Hipertensi Stage II',
            'Diabetes Mellitus Tipe 2',
            'Dermatitis Atopik',
            'Konjungtivitis Viral',
            'Rhinitis Alergi',
            'Apendisitis Akut',
        ];
        $actions = [
            'Pemeriksaan fisik, pemberian resep antifever dan antibiotik',
            'Pemeriksaan neurologis, pemberian analgesik',
            'EKG, rujukan ke kardiologi, terapi nitrogliserin',
            'Rehidrasi oral, diet ringan, obat antidiare',
            'Foto rontgen dada, tes dahak, terapi OAT',
            'Fisioterapi, antiinflamasi topikal dan oral',
            'Pengukuran TD serial, terapi amlodipine',
            'Cek gula darah, konsultasi diet, metformin',
            'Antihistamin oral, krim kortizon topikal',
            'Tetes mata antibiotik, kompres dingin',
            'Dekongestan, antihistamin, saline spray',
            'Rujukan bedah, observasi nyeri',
        ];

        $rows = [];
        // Only seed for completed appointments
        $appointments = DB::table('appointments')
            ->where('status', 'completed')
            ->get();

        foreach ($appointments as $appt) {
            $idx = rand(0, count($complaints) - 1);
            $rows[] = [
                'hospital_id'       => $appt->hospital_id,
                'patient_id'        => $appt->patient_id,
                'doctor_id'         => $appt->doctor_id,
                'appointment_id'    => $appt->id,
                'initial_complaint' => $complaints[$idx],
                'diagnosis'         => $diagnoses[$idx],
                'action_taken'      => $actions[$idx],
                'created_at'        => $appt->appointment_date,
                'updated_at'        => $appt->appointment_date,
            ];
        }

        if (!empty($rows)) {
            DB::table('medical_records')->insert($rows);
        }
    }
}
