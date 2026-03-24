<?php

namespace App\Services\Pharmacy;

use App\Models\Medicine;
use App\Models\ActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;

class MedicineService
{
    /**
     * Get paginated medicines for a hospital.
     */
    public function getMedicines(int $hospitalId, array $filters = []): LengthAwarePaginator
    {
        $query = Medicine::where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('batch_number', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['stock_status'])) {
            if ($filters['stock_status'] === 'low') {
                $query->whereRaw('stock <= minimum_stock');
            } elseif ($filters['stock_status'] === 'out') {
                $query->where('stock', '<=', 0);
            }
        }

        return $query->orderBy('name')
                     ->paginate($filters['per_page'] ?? 10);
    }

    /**
     * Store a new medicine.
     */
    public function storeMedicine(array $data, int $hospitalId): Medicine
    {
        $data['hospital_id'] = $hospitalId;
        $medicine = Medicine::create($data);

        // Logging is handled by the LogsActivity trait in the model
        return $medicine;
    }

    /**
     * Get a single medicine.
     */
    public function getMedicine(int $id, int $hospitalId): Medicine
    {
        return Medicine::where('hospital_id', $hospitalId)->findOrFail($id);
    }

    /**
     * Update an existing medicine.
     */
    public function updateMedicine(int $id, array $data, int $hospitalId): Medicine
    {
        $medicine = Medicine::where('hospital_id', $hospitalId)->findOrFail($id);
        $medicine->update($data);
        
        return $medicine;
    }

    /**
     * Delete a medicine.
     */
    public function deleteMedicine(int $id, int $hospitalId): bool
    {
        $medicine = Medicine::where('hospital_id', $hospitalId)->findOrFail($id);
        return $medicine->delete();
    }
}
