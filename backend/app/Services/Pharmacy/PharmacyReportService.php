<?php

namespace App\Services\Pharmacy;

use App\Models\Prescription;
use App\Models\ActivityLog;
use App\Models\Medicine;
use Illuminate\Support\Facades\DB;

class PharmacyReportService
{
    /**
     * Get prescription fulfillment history with filtering.
     */
    public function getPrescriptionHistory(int $hospitalId, array $filters = [])
    {
        $query = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })
            ->with(['medicalRecord.patient', 'medicalRecord.doctor', 'items.medicine']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('medicalRecord.patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        return $query->latest()->paginate($filters['per_page'] ?? 10);
    }

    /**
     * Get pharmacy activity logs.
     */
    public function getPharmacyActivityLogs(int $hospitalId, array $filters = [])
    {
        $query = ActivityLog::where('hospital_id', $hospitalId)
            ->where(function ($q) {
                $q->where('action', 'like', '%medicine%')
                  ->orWhere('action', 'like', '%prescription%');
            })
            ->with('user');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($qu) use ($search) {
                      $qu->where('name', 'like', "%{$search}%");
                  });
            });
        }

        return $query->latest()->paginate($filters['per_page'] ?? 10);
    }

    /**
     * Get summary statistics for pharmacy reports.
     */
    public function getStatistics(int $hospitalId)
    {
        $today = now()->format('Y-m-d');
        
        $totalPrescriptions = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })->count();

        $todayPrescriptions = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })->whereDate('created_at', $today)->count();

        $pendingPrescriptions = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })->where('status', 'pending')->count();

        $completedPrescriptions = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })->where('status', 'dispensed')->count();

        $lowStockItems = Medicine::where('hospital_id', $hospitalId)
            ->whereRaw('stock <= minimum_stock')
            ->count();

        return [
            'total' => $totalPrescriptions,
            'today' => $todayPrescriptions,
            'pending' => $pendingPrescriptions,
            'completed' => $completedPrescriptions,
            'low_stock' => $lowStockItems
        ];
    }
}
