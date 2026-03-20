<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Http\Requests\SuperAdmin\ReportRequest;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Laporan Rumah Sakit: Aktif vs Baru.
     */
    public function getHospitalReport(ReportRequest $request)
    {
        $activeHospitals = Hospital::where('status', 'active')->count();
        $totalHospitals = Hospital::count();
        
        $newHospitalsTrend = Hospital::select(
            DB::raw('COUNT(*) as count'), 
            DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month")
        )
        ->where('created_at', '>=', now()->subMonths(12))
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        $hospitalsByStatus = Hospital::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'active' => $activeHospitals,
                    'total' => $totalHospitals,
                ],
                'trend' => $newHospitalsTrend,
                'status_distribution' => $hospitalsByStatus
            ]
        ]);
    }

    /**
     * Laporan Pendapatan: SaaS, Paid, Unpaid.
     */
    public function getRevenueReport(ReportRequest $request)
    {
        $totalRevenue = Invoice::where('status', 'paid')->sum('amount');
        $pendingRevenue = Invoice::where('status', 'unpaid')->sum('amount');
        $waitingVerification = Invoice::where('status', 'pending_verification')->sum('amount');

        $revenueTrend = Invoice::select(
            DB::raw('SUM(amount) as total'), 
            DB::raw("DATE_FORMAT(verified_at, '%Y-%m') as month")
        )
        ->where('status', 'paid')
        ->where('verified_at', '>=', now()->subMonths(12))
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        $recentInvoices = Invoice::with('hospital:id,name')
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'paid' => $totalRevenue,
                    'unpaid' => $pendingRevenue,
                    'pending_verification' => $waitingVerification,
                ],
                'trend' => $revenueTrend,
                'recent' => $recentInvoices
            ]
        ]);
    }

    /**
     * Laporan Aktivitas Sistem: User & Fitur.
     */
    public function getActivityReport(ReportRequest $request)
    {
        $totalLogs = ActivityLog::count();
        
        $activityByType = ActivityLog::select('action', DB::raw('count(*) as count'))
            ->groupBy('action')
            ->orderBy('count', 'desc')
            ->get();

        $activityByModel = ActivityLog::select('model', DB::raw('count(*) as count'))
            ->whereNotNull('model')
            ->groupBy('model')
            ->orderBy('count', 'desc')
            ->get();

        $activityTrend = ActivityLog::select(
            DB::raw('COUNT(*) as count'), 
            DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d') as date")
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'total_logs' => $totalLogs,
                ],
                'by_action' => $activityByType,
                'by_feature' => $activityByModel,
                'trend' => $activityTrend
            ]
        ]);
    }
}
