<?php

namespace App\Services\Cashier;

use App\Models\Billing;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Get financial report data (daily or monthly)
     *
     * @param string $type "daily" or "monthly"
     * @param string $date "YYYY-MM-DD" or "YYYY-MM"
     * @return array
     */
    public function getReport(string $type, string $date)
    {
        $query = Billing::where('status', 'paid');
        // If hospital_id is required, we assume it's set by scope or we should add it if multitenant
        // We'll just filter by paid_at date

        $startDate = null;
        $endDate = null;

        if ($type === 'daily') {
            $startDate = Carbon::parse($date)->startOfDay();
            $endDate = Carbon::parse($date)->endOfDay();
        } else {
            // monthly
            $startDate = Carbon::parse($date)->startOfMonth();
            $endDate = Carbon::parse($date)->endOfMonth();
        }

        $query->whereBetween('paid_at', [$startDate, $endDate]);

        // Get total revenue
        $totalRevenue = $query->sum('total_amount');

        // Get count of paid billings
        $totalTransactions = $query->count();

        // Get grouped by payment method
        $byPaymentMethod = $query->select('payment_method', DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_method')
            ->get();

        // Get detailed transactions
        $transactions = Billing::with(['patient' => function($q) {
                $q->select('id', 'name');
            }])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->orderBy('paid_at', 'desc')
            ->get();

        return [
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'by_payment_method' => $byPaymentMethod,
            'transactions' => $transactions,
            'period' => [
                'start' => $startDate->toDateTimeString(),
                'end' => $endDate->toDateTimeString()
            ]
        ];
    }
}
