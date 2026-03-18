<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Order matters — respect FK dependencies
        $this->call([
            HospitalSeeder::class,       // 1. hospitals (no deps)
            UserSeeder::class,           // 2. users (depends on hospitals)
            ContractSeeder::class,       // 3. contracts (depends on hospitals)
            InvoiceSeeder::class,        // 4. invoices (depends on hospitals)
            MedicineSeeder::class,       // 5. medicines (depends on hospitals)
            PatientSeeder::class,        // 6. patients (depends on hospitals)
            DoctorScheduleSeeder::class, // 7. doctor_schedules (depends on hospitals+users)
            AppointmentSeeder::class,    // 8. appointments (depends on patients+users)
            MedicalRecordSeeder::class,  // 9. medical_records (depends on appointments)
            PrescriptionSeeder::class,   // 10. prescriptions + prescription_items
            BillingSeeder::class,        // 11. billings + billing_items
            ActivityLogSeeder::class,    // 12. activity_logs (last, depends on users+hospitals)
        ]);
    }
}
