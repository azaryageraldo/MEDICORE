<?php

namespace App\Services\AdminHospital;

use App\Models\Medicine;
use Illuminate\Validation\ValidationException;

class PharmacyService
{
    /**
     * Get paginated medicines with filters.
     */
    public function getMedicines(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Medicine::where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('category', 'like', '%' . $search . '%')
                  ->orWhere('batch_number', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new medicine entry.
     */
    public function createMedicine(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;
        return Medicine::create($data);
    }

    /**
     * Get a specific medicine checking hospital authorization.
     */
    public function getMedicineById(int $id, int $hospitalId)
    {
        $medicine = Medicine::findOrFail($id);

        if ($medicine->hospital_id !== $hospitalId) {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to medicine data']);
        }

        return $medicine;
    }

    /**
     * Update a medicine.
     */
    public function updateMedicine(int $id, array $data, int $hospitalId)
    {
        $medicine = $this->getMedicineById($id, $hospitalId);
        $medicine->update($data);

        return $medicine;
    }

    /**
     * Delete a medicine.
     */
    public function deleteMedicine(int $id, int $hospitalId)
    {
        $medicine = $this->getMedicineById($id, $hospitalId);
        return $medicine->delete();
    }
}
