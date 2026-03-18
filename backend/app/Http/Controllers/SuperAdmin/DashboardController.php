<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\User;
use App\Models\Patient;
use App\Models\Contract;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // ─── Core Stats ──────────────────────────────────────────────────
        $totalHospitals         = Hospital::count();
        $activeHospitals        = Hospital::where('status', 'active')->count();
        $inactiveHospitals      = Hospital::whereIn('status', ['inactive', 'suspended'])->count();
        $totalUsers             = User::count();
        $totalDoctors           = User::where('role', 'doctor')->count();
        $totalPatients          = Patient::count();

        // ─── Monthly Hospital Registrations (last 6 months) ──────────────
        $months = [];
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');
            $monthlyData[] = Hospital::whereYear('created_at', $date->year)
                                     ->whereMonth('created_at', $date->month)
                                     ->count();
        }

        // ─── Monthly Patient Visits (last 6 months) ───────────────────────
        $patientMonthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $patientMonthlyData[] = Patient::whereYear('created_at', $date->year)
                                           ->whereMonth('created_at', $date->month)
                                           ->count();
        }

        // ─── Expiring Contracts (within 30 days) ─────────────────────────
        $expiringContracts = Contract::with('hospital')
            ->where('status', 'active')
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays(30)])
            ->orderBy('end_date')
            ->take(5)
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'hospital'     => $c->hospital->name ?? '-',
                'service_type' => $c->service_type,
                'end_date'     => $c->end_date->format('d M Y'),
                'days_left'    => Carbon::today()->diffInDays($c->end_date),
            ]);

        // ─── Recent Activity Log (last 8) ────────────────────────────────
        $recentActivities = ActivityLog::with('user')
            ->orderByDesc('created_at')
            ->take(8)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'user'        => $a->user->name ?? 'System',
                'action'      => $a->action,
                'description' => $a->description,
                'created_at'  => $a->created_at->diffForHumans(),
            ]);

        // ─── Recent Hospitals ─────────────────────────────────────────────
        $recentHospitals = Hospital::orderByDesc('created_at')
            ->take(5)
            ->get(['id', 'name', 'domain', 'status', 'created_at']);

        return response()->json([
            'status' => 'success',
            'data' => [
                // Stats
                'total_hospitals'    => $totalHospitals,
                'active_hospitals'   => $activeHospitals,
                'inactive_hospitals' => $inactiveHospitals,
                'total_users'        => $totalUsers,
                'total_doctors'      => $totalDoctors,
                'total_patients'     => $totalPatients,
                // Charts
                'chart_months'            => $months,
                'chart_hospitals_monthly' => $monthlyData,
                'chart_patients_monthly'  => $patientMonthlyData,
                // Lists
                'expiring_contracts'  => $expiringContracts,
                'recent_activities'   => $recentActivities,
                'recent_hospitals'    => $recentHospitals,
            ]
        ]);
    }
}

