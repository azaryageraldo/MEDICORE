<?php

namespace App\Services\Pharmacy;

use App\Models\Prescription;
use App\Models\Medicine;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class PrescriptionService
{
    /**
     * Get paginated prescriptions for a hospital.
     */
    public function getPrescriptions(int $hospitalId, array $filters = []): LengthAwarePaginator
    {
        $query = Prescription::with([
            'medicalRecord.patient:id,name,medical_record_number',
            'medicalRecord.doctor:id,name',
            'items.medicine:id,name,unit'
        ])
        ->whereHas('medicalRecord', function ($q) use ($hospitalId) {
            $q->where('hospital_id', $hospitalId);
        });

        // Search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('medicalRecord.patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('created_at')
                     ->paginate($filters['per_page'] ?? 10);
    }

    /**
     * Get single prescription details.
     */
    public function getPrescription(int $id, int $hospitalId): ?Prescription
    {
        return Prescription::with([
            'medicalRecord.patient:id,name,medical_record_number,gender,dob',
            'medicalRecord.doctor:id,name',
            'items.medicine:id,name,unit,price,stock'
        ])
        ->whereHas('medicalRecord', function ($q) use ($hospitalId) {
            $q->where('hospital_id', $hospitalId);
        })
        ->findOrFail($id);
    }

    /**
     * Update prescription status and handle inventory if dispensed.
     */
    public function updateStatus(int $id, array $data, int $hospitalId): Prescription
    {
        return DB::transaction(function () use ($id, $data, $hospitalId) {
            $prescription = Prescription::with('items.medicine')
                ->whereHas('medicalRecord', function ($q) use ($hospitalId) {
                    $q->where('hospital_id', $hospitalId);
                })
                ->findOrFail($id);

            $oldStatus = $prescription->status;
            $newStatus = $data['status'];

            // If status is being changed to 'dispensed', we need to reduce stock
            if ($newStatus === 'dispensed' && $oldStatus !== 'dispensed') {
                foreach ($prescription->items as $item) {
                    $medicine = $item->medicine;
                    if ($medicine->stock < $item->quantity) {
                        throw new \Exception("Stok obat {$medicine->name} tidak mencukupi. Stok: {$medicine->stock}, Dibutuhkan: {$item->quantity}");
                    }
                    $medicine->decrement('stock', $item->quantity);
                }
            }
            
            // If status was 'dispensed' and is being changed back (e.g., cancelled), we might want to return stock
            // But usually cancelled prescriptions don't return stock automatically unless handled specifically.
            // For now, let's keep it simple: only reduce when dispensed.

            $prescription->update([
                'status' => $newStatus,
                'notes' => $data['notes'] ?? $prescription->notes,
            ]);

            // Manual log for specific action if needed, though trait handles general updates
            ActivityLog::create([
                'user_id' => auth()->id(),
                'hospital_id' => $hospitalId,
                'action' => 'dispense_prescription',
                'model' => Prescription::class,
                'model_id' => $prescription->id,
                'description' => "Mengubah status resep ID: {$prescription->id} menjadi {$newStatus}",
                'ip_address' => request()->ip(),
                'user_agent' => substr(request()->userAgent(), 0, 250),
            ]);

            return $prescription;
        });
    }
}
