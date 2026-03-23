<?php

namespace App\Services\Doctor;

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\MedicalRecord;
use App\Models\ActivityLog;
use App\Models\Medicine;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PrescriptionService
{
    /**
     * Get a list of patients/EMRs that need prescriptions or history of prescriptions.
     */
    public function getPrescriptions(int $doctorId, int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Prescription::with(['medicalRecord.patient', 'items.medicine'])
            ->whereHas('medicalRecord', function ($q) use ($doctorId, $hospitalId) {
                $q->where('doctor_id', $doctorId)->where('hospital_id', $hospitalId);
            });

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get available medicines for the hospital
     */
    public function getMedicines(int $hospitalId, string $search = '')
    {
        $query = Medicine::where('hospital_id', $hospitalId);
        
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name', 'asc')->limit(50)->get();
    }

    /**
     * Get EMRs created by this doctor that don't have a prescription yet.
     */
    public function getPendingEMR(int $doctorId, int $hospitalId)
    {
        return MedicalRecord::with('patient')
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->whereDoesntHave('prescription')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
    }

    /**
     * Create a new E-Prescription.
     */
    public function createPrescription(array $data, int $doctorId, int $hospitalId, string $ipAddress): Prescription
    {
        return DB::transaction(function () use ($data, $doctorId, $hospitalId, $ipAddress) {
            // Verify Medical Record belongs to this doctor and hospital
            $emr = MedicalRecord::where('id', $data['medical_record_id'])
                ->where('doctor_id', $doctorId)
                ->where('hospital_id', $hospitalId)
                ->firstOrFail();

            // Create Prescription Header
            $prescription = Prescription::create([
                'medical_record_id' => $emr->id,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending', // Pending to be dispensed by pharmacy
            ]);

            // Insert Items
            foreach ($data['items'] as $item) {
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'medicine_id' => $item['medicine_id'],
                    'quantity' => $item['quantity'],
                    'dosage' => $item['dosage'],
                ]);
            }

            // Log Activity
            ActivityLog::create([
                'user_id' => $doctorId,
                'hospital_id' => $hospitalId,
                'action' => 'CREATE_PRESCRIPTION',
                'model' => 'Prescription',
                'model_id' => $prescription->id,
                'description' => "Dokter membuat E-Prescription untuk pasien {$emr->patient->name}",
                'ip_address' => $ipAddress,
            ]);

            return $prescription->load(['medicalRecord.patient', 'items.medicine']);
        });
    }
}
