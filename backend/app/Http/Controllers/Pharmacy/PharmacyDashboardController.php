<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Services\Pharmacy\PharmacyDashboardService;
use Illuminate\Http\JsonResponse;

class PharmacyDashboardController extends Controller
{
    protected PharmacyDashboardService $service;

    public function __construct(PharmacyDashboardService $service)
    {
        $this->service = $service;
    }

    public function index(): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $data = $this->service->getDashboardData($hospitalId);

        return response()->json($data);
    }
}
