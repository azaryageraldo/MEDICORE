<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Cashier\FinancialReportService;

class FinancialReportController extends Controller
{
    protected $reportService;

    public function __construct(FinancialReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Get financial report.
     * Query Params:
     * - type: 'daily' | 'monthly' (default: daily)
     * - date: YYYY-MM-DD or YYYY-MM (default: today / this month)
     */
    public function index(\App\Http\Requests\Cashier\FinancialReportRequest $request)
    {
        $type = $request->query('type', 'daily');
        $date = $request->query('date', date('Y-m-d'));

        // If monthly, ensure date format handles YYYY-MM by appending -01 just in case,
        // Carbon parse will handle YYYY-MM
        if ($type === 'monthly' && strlen($date) === 7) {
            $date .= '-01';
        }

        try {
            $report = $this->reportService->getReport($type, $date);
            return response()->json([
                'success' => true,
                'data' => $report,
                'message' => 'Report fetched successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch report: ' . $e->getMessage()
            ], 500);
        }
    }
}
