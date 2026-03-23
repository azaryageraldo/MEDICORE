<?php

namespace App\Services\Doctor;

use App\Models\Patient;
use App\Models\MedicalRecord;
use App\Models\ActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PatientService
{
    /**
     * Get paginated list of patients for the doctor's hospital.
     */
    public function getPatients(int $hospitalId, int $doctorId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Patient::where('hospital_id', $hospitalId)
            ->whereHas('appointments', function ($q) use ($doctorId) {
                $q->where('doctor_id', $doctorId);
            });

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name', 'asc')->paginate($perPage);
    }

    /**
     * Get patient details by ID.
     */
    public function getPatientDetails(int $patientId, int $hospitalId, int $doctorId, string $ipAddress): Patient
    {
        $patient = Patient::where('id', $patientId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        // Log activity: Doctor viewing patient details
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'VIEW_PATIENT_DETAILS',
            'model' => 'Patient',
            'model_id' => $patient->id,
            'description' => "Dokter melihat detail pasien: {$patient->name} (RM: {$patient->medical_record_number})",
            'ip_address' => $ipAddress,
        ]);

        return $patient;
    }

    /**
     * Get medical history (Medical Records) for a patient.
     */
    public function getPatientMedicalHistory(int $patientId, int $hospitalId, int $doctorId, array $filters, int $perPage = 10, string $ipAddress): LengthAwarePaginator
    {
        $patient = Patient::where('id', $patientId)->where('hospital_id', $hospitalId)->firstOrFail();

        $query = MedicalRecord::with(['doctor', 'attachments', 'appointment'])
            ->where('patient_id', $patient->id)
            ->where('hospital_id', $hospitalId);

        // Optional filter if doctor only wants to see their own records, etc.
        // Currently fetches all records from the same hospital.

        $history = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Log activity: Doctor viewing patient history
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'VIEW_PATIENT_HISTORY',
            'model' => 'Patient',
            'model_id' => $patient->id,
            'description' => "Dokter melihat riwayat medis pasien: {$patient->name}",
            'ip_address' => $ipAddress,
        ]);

        return $history;
    }
}
