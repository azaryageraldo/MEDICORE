<?php

namespace App\Services\AdminHospital;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DoctorService
{
    /**
     * Get paginated doctors with filters.
     */
    public function getDoctors(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = User::where('hospital_id', $hospitalId)
            ->where('role', 'doctor');

        if (!empty($filters['specialization'])) {
            $query->where('specialization', $filters['specialization']);
        }

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active'] === 'true' || $filters['is_active'] === '1');
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new doctor.
     */
    public function createDoctor(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;
        $data['role'] = 'doctor';
        $data['password'] = Hash::make($data['password']);
        
        return User::create($data);
    }

    /**
     * Get a specific doctor ensuring they belong to the hospital.
     */
    public function getDoctorById(int $id, int $hospitalId)
    {
        $doctor = User::findOrFail($id);
        
        if ($doctor->hospital_id !== $hospitalId || $doctor->role !== 'doctor') {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to doctor data']);
        }

        return $doctor;
    }

    /**
     * Update an existing doctor.
     */
    public function updateDoctor(int $id, array $data, int $hospitalId)
    {
        $doctor = $this->getDoctorById($id, $hospitalId);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $doctor->update($data);

        return $doctor;
    }

    /**
     * Delete a doctor.
     */
    public function deleteDoctor(int $id, int $hospitalId)
    {
        $doctor = $this->getDoctorById($id, $hospitalId);
        return $doctor->delete();
    }
}
