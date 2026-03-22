<?php

namespace App\Services\AdminHospital;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use App\Models\Hospital;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class DashboardService
{
    /**
     * Get aggregate statistics and array data for Admin Hospital dashboard.
     */
    public function getDashboardData(int $hospitalId)
    {
        $hospital = Hospital::find($hospitalId);
        if (!$hospital) {
            throw ValidationException::withMessages(['hospital_id' => 'Hospital not found for this user.']);
        }

        $today = Carbon::today();
        
        // Stats
        $stats = [
            'patients' => [
                'today'   => Patient::where('hospital_id', $hospitalId)->whereDate('created_at', $today)->count(),
                'monthly' => Patient::where('hospital_id', $hospitalId)->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year)->count(),
                'yearly'  => Patient::where('hospital_id', $hospitalId)->whereYear('created_at', Carbon::now()->year)->count(),
            ],
            'active_doctors' => User::where('hospital_id', $hospitalId)->where('role', 'doctor')->where('is_active', true)->count(),
            'appointments_today' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $today)->count(),
            'outpatient' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $today)->count(),
            'inpatient'  => 0,
            'revenue' => [
                'today'   => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereDate('paid_at', $today)->sum('total_amount'),
                'monthly' => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereMonth('paid_at', Carbon::now()->month)->whereYear('paid_at', Carbon::now()->year)->sum('total_amount'),
            ]
        ];

        // Charts
        $visitChart = [];
        $revenueChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $formattedDate = $date->format('d M');
            
            $visitChart[] = [
                'date'  => $formattedDate,
                'count' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $date)->count()
            ];
            
            $revenueChart[] = [
                'date'   => $formattedDate,
                'amount' => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereDate('paid_at', $date)->sum('total_amount')
            ];
        }

        // Notifications
        $notifications = [];
        $lowStockMedicines = Medicine::where('hospital_id', $hospitalId)->where('stock', '<', 10)->limit(5)->get();
        foreach ($lowStockMedicines as $medicine) {
            $notifications[] = [
                'type'       => 'warning',
                'title'      => 'Stok Obat Menipis',
                'message'    => "Stok {$medicine->name} tersisa {$medicine->stock} unit.",
                'created_at' => $medicine->updated_at
            ];
        }

        $pendingPaymentsCount = Billing::where('hospital_id', $hospitalId)->where('status', 'unpaid')->count();
        if ($pendingPaymentsCount > 0) {
            $notifications[] = [
                'type'       => 'info',
                'title'      => 'Pembayaran Pending',
                'message'    => "Terdapat {$pendingPaymentsCount} tagihan yang belum dibayar.",
                'created_at' => Carbon::now()
            ];
        }

        // Recent Activity
        $activities = ActivityLog::with('user:id,name')
            ->where('hospital_id', $hospitalId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return [
            'hospital'          => $hospital,
            'stats'             => $stats,
            'charts'            => [
                'visits'  => $visitChart,
                'revenue' => $revenueChart,
            ],
            'notifications'     => $notifications,
            'recent_activities' => $activities,
        ];
    }
}
