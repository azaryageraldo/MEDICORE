<?php

namespace App\Services\SuperAdmin;

use App\Models\Hospital;
use App\Models\Invoice;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getHospitalReportData()
    {
        return [
            'summary' => [
                'active' => Hospital::where('status', 'active')->count(),
                'total' => Hospital::count(),
            ],
            'trend' => Hospital::select(
                DB::raw('COUNT(*) as count'), 
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month")
            )
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get(),
            'status_distribution' => Hospital::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
        ];
    }

    public function getRevenueReportData()
    {
        return [
            'summary' => [
                'paid' => Invoice::where('status', 'paid')->sum('amount'),
                'unpaid' => Invoice::where('status', 'unpaid')->sum('amount'),
                'pending_verification' => Invoice::where('status', 'pending_verification')->sum('amount'),
            ],
            'trend' => Invoice::select(
                DB::raw('SUM(amount) as total'), 
                DB::raw("DATE_FORMAT(verified_at, '%Y-%m') as month")
            )
            ->where('status', 'paid')
            ->where('verified_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get(),
            'recent' => Invoice::with('hospital:id,name')
                ->latest()
                ->limit(10)
                ->get()
        ];
    }

    public function getActivityReportData()
    {
        return [
            'summary' => [
                'total_logs' => ActivityLog::count(),
            ],
            'by_action' => ActivityLog::select('action', DB::raw('count(*) as count'))
                ->groupBy('action')
                ->orderBy('count', 'desc')
                ->get(),
            'by_feature' => ActivityLog::select('model', DB::raw('count(*) as count'))
                ->whereNotNull('model')
                ->groupBy('model')
                ->orderBy('count', 'desc')
                ->get(),
            'trend' => ActivityLog::select(
                DB::raw('COUNT(*) as count'), 
                DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d') as date")
            )
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get()
        ];
    }
}
