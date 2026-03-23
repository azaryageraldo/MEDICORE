<?php

namespace App\Services\Pharmacy;

use App\Models\ActivityLog;
use App\Models\Medicine;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PharmacyDashboardService
{
    public function getDashboardData(int $hospitalId): array
    {
        $today = Carbon::today();
        $thirtyDaysFromNow = Carbon::today()->addDays(30);
        $sevenDaysAgo = Carbon::today()->subDays(6);

        // ── Stat Card 1: Resep masuk hari ini (prescriptions via hospital) ──
        $prescriptionsToday = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId, $today) {
            $q->where('hospital_id', $hospitalId)
              ->whereDate('created_at', $today);
        })->count();

        // ── Stat Card 2: Resep yang sudah ditebus/diselesaikan hari ini ──
        $dispensedToday = Prescription::where('status', 'dispensed')
            ->whereHas('medicalRecord', function ($q) use ($hospitalId, $today) {
                $q->where('hospital_id', $hospitalId)
                  ->whereDate('updated_at', $today);
            })->count();

        // ── Stat Card 3: Total jumlah item obat keluar hari ini ──
        $medicinesOutToday = PrescriptionItem::whereHas('prescription', function ($q) use ($hospitalId, $today) {
            $q->where('status', 'dispensed')
              ->whereHas('medicalRecord', function ($q2) use ($hospitalId, $today) {
                $q2->where('hospital_id', $hospitalId)
                   ->whereDate('updated_at', $today);
              });
        })->sum('quantity');

        // ── Stat Card 4: Resep pending (belum diproses) ──
        $pendingPrescriptions = Prescription::where('status', 'pending')
            ->whereHas('medicalRecord', function ($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            })->count();

        // ── Stat Card 5: Total item obat di inventaris ──
        $totalMedicines = Medicine::where('hospital_id', $hospitalId)->count();

        // ── Notifications: stok menipis ──
        $lowStockMedicines = Medicine::where('hospital_id', $hospitalId)
            ->whereRaw('stock <= minimum_stock')
            ->orderBy('stock')
            ->take(5)
            ->get(['id', 'name', 'stock', 'minimum_stock', 'unit']);

        // ── Notifications: mendekati expired (30 hari ke depan) ──
        $nearExpiryMedicines = Medicine::where('hospital_id', $hospitalId)
            ->whereNotNull('expired_date')
            ->where('expired_date', '<=', $thirtyDaysFromNow)
            ->where('expired_date', '>=', $today)
            ->orderBy('expired_date')
            ->take(5)
            ->get(['id', 'name', 'expired_date', 'stock', 'unit']);

        // ── Chart: penggunaan obat 7 hari terakhir (jumlah items dispensed) ──
        $medicineUsageChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $count = PrescriptionItem::whereHas('prescription', function ($q) use ($hospitalId, $date) {
                $q->where('status', 'dispensed')
                  ->whereHas('medicalRecord', function ($q2) use ($hospitalId, $date) {
                    $q2->where('hospital_id', $hospitalId)
                       ->whereDate('updated_at', $date);
                  });
            })->sum('quantity');
            $medicineUsageChart[] = [
                'date'  => $date->format('d M'),
                'count' => (int) $count,
            ];
        }

        // ── Chart: resep masuk per hari 7 hari terakhir ──
        $prescriptionChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $count = Prescription::whereHas('medicalRecord', function ($q) use ($hospitalId, $date) {
                $q->where('hospital_id', $hospitalId)
                  ->whereDate('created_at', $date);
            })->count();
            $prescriptionChart[] = [
                'date'  => $date->format('d M'),
                'count' => (int) $count,
            ];
        }

        // ── Recent Prescriptions (antrian terbaru) ──
        $recentPrescriptions = Prescription::with([
            'medicalRecord.patient:id,name',
            'medicalRecord.doctor:id,name',
            'items.medicine:id,name,unit',
        ])
        ->whereHas('medicalRecord', function ($q) use ($hospitalId) {
            $q->where('hospital_id', $hospitalId);
        })
        ->orderByDesc('created_at')
        ->take(3)
        ->get();

        // ── Activity Log farmasi terbaru ──
        $recentActivities = ActivityLog::with('user:id,name,role')
            ->where('hospital_id', $hospitalId)
            ->whereIn('action', ['login', 'logout', 'create_prescription', 'dispense', 'update_stock', 'create_staff'])
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        // ── Notifikasi gabungan ──
        $notifications = [];

        foreach ($lowStockMedicines as $med) {
            $notifications[] = [
                'type'       => 'warning',
                'icon'       => 'stock',
                'title'      => 'Stok Menipis: ' . $med->name,
                'message'    => "Sisa stok: {$med->stock} {$med->unit} (minimum: {$med->minimum_stock} {$med->unit})",
                'created_at' => now()->toDateTimeString(),
            ];
        }

        foreach ($nearExpiryMedicines as $med) {
            $daysLeft = Carbon::today()->diffInDays($med->expired_date);
            $notifications[] = [
                'type'       => 'danger',
                'icon'       => 'expiry',
                'title'      => 'Mendekati Expired: ' . $med->name,
                'message'    => "Expired: " . Carbon::parse($med->expired_date)->format('d M Y') . " ({$daysLeft} hari lagi), stok: {$med->stock} {$med->unit}",
                'created_at' => now()->toDateTimeString(),
            ];
        }

        if ($pendingPrescriptions > 0) {
            $notifications[] = [
                'type'       => 'info',
                'icon'       => 'prescription',
                'title'      => "{$pendingPrescriptions} Resep Menunggu Diproses",
                'message'    => "Ada {$pendingPrescriptions} resep dari dokter yang belum ditebus.",
                'created_at' => now()->toDateTimeString(),
            ];
        }

        return [
            'stats' => [
                'prescriptions_today'  => $prescriptionsToday,
                'dispensed_today'      => $dispensedToday,
                'medicines_out_today'  => (int) $medicinesOutToday,
                'pending_prescriptions'=> $pendingPrescriptions,
                'total_medicines'      => $totalMedicines,
                'low_stock_count'      => $lowStockMedicines->count(),
                'near_expiry_count'    => $nearExpiryMedicines->count(),
            ],
            'charts' => [
                'medicine_usage'  => $medicineUsageChart,
                'prescriptions'   => $prescriptionChart,
            ],
            'notifications'        => $notifications,
            'recent_prescriptions' => $recentPrescriptions,
            'recent_activities'    => $recentActivities,
            'low_stock_medicines'  => $lowStockMedicines,
            'near_expiry_medicines'=> $nearExpiryMedicines,
        ];
    }
}
