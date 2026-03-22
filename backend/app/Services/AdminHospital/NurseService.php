<?php

namespace App\Services\AdminHospital;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class NurseService
{
    /**
     * Get paginated nurses with filters.
     */
    public function getNurses(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = User::where('hospital_id', $hospitalId)
            ->where('role', 'nurse');

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['shift'])) {
            $query->where('shift', $filters['shift']);
        }
        
        if (!empty($filters['poly_assigned'])) {
            $query->where('poly_assigned', 'like', '%' . $filters['poly_assigned'] . '%');
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active'] === 'true' || $filters['is_active'] === '1');
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new nurse.
     */
    public function createNurse(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;
        $data['role'] = 'nurse';
        $data['password'] = Hash::make($data['password']);
        
        return User::create($data);
    }

    /**
     * Get a specific nurse ensuring they belong to the hospital.
     */
    public function getNurseById(int $id, int $hospitalId)
    {
        $nurse = User::findOrFail($id);
        
        if ($nurse->hospital_id !== $hospitalId || $nurse->role !== 'nurse') {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to nurse data']);
        }

        return $nurse;
    }

    /**
     * Update an existing nurse.
     */
    public function updateNurse(int $id, array $data, int $hospitalId)
    {
        $nurse = $this->getNurseById($id, $hospitalId);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $nurse->update($data);

        return $nurse;
    }

    /**
     * Delete a nurse.
     */
    public function deleteNurse(int $id, int $hospitalId)
    {
        $nurse = $this->getNurseById($id, $hospitalId);
        return $nurse->delete();
    }
}
