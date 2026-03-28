<?php

namespace App\Services\Cashier;

use App\Models\Billing;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardService
{
    public function getDashboardData($request)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        // Define date range if requested, default to today for daily metrics
        $date = $request->input('date', Carbon::today()->toDateString());
        
        $startDate = Carbon::parse($date)->startOfDay();
        $endDate = Carbon::parse($date)->endOfDay();

        // Transaksi Harian
        $dailyTransactionsCount = Billing::where('hospital_id', $hospitalId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->count();

        $dailyRevenue = Billing::where('hospital_id', $hospitalId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('total_amount');

        // Total Pendapatan Keseluruhan (or maybe monthly, let's provide total and monthly)
        $totalRevenue = Billing::where('hospital_id', $hospitalId)
            ->where('status', 'paid')
            ->sum('total_amount');
            
        // Additional metric: Pendapatan Bulan Ini
        $startOfMonth = Carbon::parse($date)->startOfMonth();
        $endOfMonth = Carbon::parse($date)->endOfMonth();
        
        $monthlyRevenue = Billing::where('hospital_id', $hospitalId)
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        // Recent Transactions
        $recentTransactions = Billing::with(['patient' => function ($query) {
                $query->select('id', 'name');
            }])
            ->where('hospital_id', $hospitalId)
            ->where('status', 'paid')
            ->orderBy('paid_at', 'desc')
            ->limit(5)
            ->get(['id', 'patient_id', 'total_amount', 'payment_method', 'paid_at', 'status']);

        return [
            'daily_transactions_count' => $dailyTransactionsCount,
            'daily_revenue' => $dailyRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'total_revenue' => $totalRevenue,
            'recent_transactions' => $recentTransactions,
        ];
    }
}
