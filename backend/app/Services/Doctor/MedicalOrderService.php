<?php

namespace App\Services\Doctor;

use App\Models\MedicalOrder;
use App\Models\MedicalOrderItem;
use App\Models\Patient;
use App\Models\ActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MedicalOrderService
{
    /**
     * Get paginated orders for this doctor
     */
    public function getOrders(int $doctorId, int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = MedicalOrder::with(['patient', 'items'])
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            });
        }
        
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get recent patients visited to make order easy
     */
    public function getRecentPatients(int $doctorId, int $hospitalId, ?string $search = '')
    {
        $query = Patient::where('hospital_id', $hospitalId)
            ->whereHas('appointments', function ($q) use ($doctorId) {
                $q->where('doctor_id', $doctorId);
            });
        
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            });
        }
        
        return $query->limit(20)->get();
    }

    /**
     * Create a new Medical Order (Lab/Radiology)
     */
    public function createOrder(array $data, int $doctorId, int $hospitalId, string $ipAddress): MedicalOrder
    {
        return DB::transaction(function () use ($data, $doctorId, $hospitalId, $ipAddress) {
            $patient = Patient::where('id', $data['patient_id'])->where('hospital_id', $hospitalId)->firstOrFail();

            $order = MedicalOrder::create([
                'hospital_id' => $hospitalId,
                'patient_id' => $patient->id,
                'doctor_id' => $doctorId,
                'medical_record_id' => $data['medical_record_id'] ?? null,
                'type' => $data['type'],
                'status' => 'pending',
                'priority' => $data['priority'] ?? 'normal',
                'clinical_diagnosis' => $data['clinical_diagnosis'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                MedicalOrderItem::create([
                    'medical_order_id' => $order->id,
                    'test_name' => $item['test_name'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            $typeLabel = $data['type'] === 'lab' ? 'Laboratorium' : 'Radiologi';
            
            ActivityLog::create([
                'user_id' => $doctorId,
                'hospital_id' => $hospitalId,
                'action' => 'CREATE_MEDICAL_ORDER',
                'model' => 'MedicalOrder',
                'model_id' => $order->id,
                'description' => "Dokter membuat order penunjang {$typeLabel} untuk pasien {$patient->name}",
                'ip_address' => $ipAddress,
            ]);

            return $order->load(['patient', 'items']);
        });
    }
}
