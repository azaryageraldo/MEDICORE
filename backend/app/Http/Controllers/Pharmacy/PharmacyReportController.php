<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Services\Pharmacy\PharmacyReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyReportController extends Controller
{
    protected PharmacyReportService $service;

    public function __construct(PharmacyReportService $service)
    {
        $this->service = $service;
    }

    /**
     * Get prescription fulfillment history.
     */
    public function index(Request $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $filters = $request->only(['search', 'status', 'start_date', 'end_date', 'per_page']);
        $reports = $this->service->getPrescriptionHistory($hospitalId, $filters);

        return response()->json($reports);
    }

    /**
     * Get statistics for pharmacy report.
     */
    public function getStatistics(): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $stats = $this->service->getStatistics($hospitalId);
        return response()->json($stats);
    }

    /**
     * Get activity logs for pharmacy.
     */
    public function getActivityLogs(Request $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $filters = $request->only(['search', 'action', 'per_page']);
        $logs = $this->service->getPharmacyActivityLogs($hospitalId, $filters);

        return response()->json($logs);
    }
}
