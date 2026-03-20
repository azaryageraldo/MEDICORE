<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\DashboardRequest;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics for Admin Hospital.
     */
    public function index(DashboardRequest $request): JsonResponse
    {
        $user = $request->user();
        $hospitalId = $user->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not found for this user.'], 404);
        }

        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $startOfYear = Carbon::now()->startOfYear();

        $hospital = \App\Models\Hospital::find($hospitalId);

        // 1. Statistics
        $stats = [
            'patients' => [
                'today' => Patient::where('hospital_id', $hospitalId)->whereDate('created_at', $today)->count(),
                'monthly' => Patient::where('hospital_id', $hospitalId)->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year)->count(),
                'yearly' => Patient::where('hospital_id', $hospitalId)->whereYear('created_at', Carbon::now()->year)->count(),
            ],
            'active_doctors' => User::where('hospital_id', $hospitalId)->where('role', 'doctor')->where('is_active', true)->count(),
            'appointments_today' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $today)->count(),
            'outpatient' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $today)->count(), // Placeholder: All are outpatient for now
            'inpatient' => 0, // Placeholder
            'revenue' => [
                'today' => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereDate('paid_at', $today)->sum('total_amount'),
                'monthly' => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereMonth('paid_at', Carbon::now()->month)->whereYear('paid_at', Carbon::now()->year)->sum('total_amount'),
            ]
        ];

        // 2. Charts
        // Visit Chart (Last 7 Days)
        $visitChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $visitChart[] = [
                'date' => $date->format('d M'),
                'count' => Appointment::where('hospital_id', $hospitalId)->whereDate('appointment_date', $date)->count()
            ];
        }

        // Revenue Chart (Last 7 Days)
        $revenueChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $revenueChart[] = [
                'date' => $date->format('d M'),
                'amount' => (float) Billing::where('hospital_id', $hospitalId)->where('status', 'paid')->whereDate('paid_at', $date)->sum('total_amount')
            ];
        }

        // 3. Notifications
        $notifications = [];
        
        // Low medicine stock
        $lowStockMedicines = Medicine::where('hospital_id', $hospitalId)->where('stock', '<', 10)->limit(5)->get();
        foreach ($lowStockMedicines as $medicine) {
            $notifications[] = [
                'type' => 'warning',
                'title' => 'Stok Obat Menipis',
                'message' => "Stok {$medicine->name} tersisa {$medicine->stock} unit.",
                'created_at' => $medicine->updated_at
            ];
        }

        // Pending payments
        $pendingPaymentsCount = Billing::where('hospital_id', $hospitalId)->where('status', 'unpaid')->count();
        if ($pendingPaymentsCount > 0) {
            $notifications[] = [
                'type' => 'info',
                'title' => 'Pembayaran Pending',
                'message' => "Terdapat {$pendingPaymentsCount} tagihan yang belum dibayar.",
                'created_at' => Carbon::now()
            ];
        }

        // 4. Recent Activity
        $activities = ActivityLog::with('user:id,name')
            ->where('hospital_id', $hospitalId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'hospital' => $hospital,
            'stats' => $stats,
            'charts' => [
                'visits' => $visitChart,
                'revenue' => $revenueChart,
            ],
            'notifications' => $notifications,
            'recent_activities' => $activities,
        ]);
    }
}
