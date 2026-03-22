<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\ReportFilterRequest;
use App\Services\AdminHospital\ReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function index(ReportFilterRequest $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;
        
        $data = $this->reportService->generateReport(
            $hospitalId, 
            $request->type, 
            $request->start_date, 
            $request->end_date
        );

        return response()->json($data);
    }
}
