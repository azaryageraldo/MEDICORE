<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ReportRequest;
use App\Services\SuperAdmin\ReportService;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function getHospitalReport(ReportRequest $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->reportService->getHospitalReportData()
        ]);
    }

    public function getRevenueReport(ReportRequest $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->reportService->getRevenueReportData()
        ]);
    }

    public function getActivityReport(ReportRequest $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->reportService->getActivityReportData()
        ]);
    }
}
