<?php

namespace App\Services\Nurse;

use App\Models\Patient;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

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
    public function createPatient(array $data, int $hospitalId, int $userId)
    {
        return DB::transaction(function () use ($data, $hospitalId, $userId) {
            $data['hospital_id'] = $hospitalId;
            
            $date = now()->format('Ymd');
            $latestPatient = Patient::where('hospital_id', $hospitalId)
                ->whereDate('created_at', now()->toDateString())
                ->orderBy('id', 'desc')
                ->first();

            $sequence = $latestPatient ? intval(substr($latestPatient->medical_record_number, -4)) + 1 : 1;
            $data['medical_record_number'] = 'RM-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

            $patient = Patient::create($data);

            ActivityLog::create([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'action' => 'created',
                'model' => 'Patient',
                'model_id' => $patient->id,
                'description' => "Perawat menambahkan data pasien baru: {$patient->name}",
                'ip_address' => request()->ip(),
            ]);

            return $patient;
        });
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
    public function updatePatient(int $id, array $data, int $hospitalId, int $userId)
    {
        return DB::transaction(function () use ($id, $data, $hospitalId, $userId) {
            $patient = $this->getPatientById($id, $hospitalId);
            $patient->update($data);

            ActivityLog::create([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'action' => 'updated',
                'model' => 'Patient',
                'model_id' => $patient->id,
                'description' => "Perawat memperbarui data pasien: {$patient->name}",
                'ip_address' => request()->ip(),
            ]);

            return $patient;
        });
    }
}
