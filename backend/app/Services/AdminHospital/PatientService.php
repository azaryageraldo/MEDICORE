<?php

namespace App\Services\AdminHospital;

use App\Models\Patient;

class PatientService
{
    /**
     * Get paginated patients with filters.
     */
    public function getPatients(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Patient::where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('nik', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['guarantor'])) {
            $query->where('guarantor', $filters['guarantor']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new patient and automatically generate the Medical Record Number (RM).
     */
    public function createPatient(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;
        
        $date = now()->format('Ymd');
        $latestPatient = Patient::where('hospital_id', $hospitalId)
            ->whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $latestPatient ? intval(substr($latestPatient->medical_record_number, -4)) + 1 : 1;
        $data['medical_record_number'] = 'RM-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

        return Patient::create($data);
    }

    /**
     * Get a specific patient ensuring they belong to the hospital.
     */
    public function getPatientById(int $id, int $hospitalId)
    {
        $patient = Patient::findOrFail($id);
        
        if ($patient->hospital_id !== $hospitalId) {
            abort(403, 'Unauthorized');
        }

        return $patient;
    }

    /**
     * Update an existing patient.
     */
    public function updatePatient(int $id, array $data, int $hospitalId)
    {
        $patient = $this->getPatientById($id, $hospitalId);
        $patient->update($data);

        return $patient;
    }

    /**
     * Delete a patient.
     */
    public function deletePatient(int $id, int $hospitalId)
    {
        $patient = $this->getPatientById($id, $hospitalId);
        return $patient->delete();
    }
}
