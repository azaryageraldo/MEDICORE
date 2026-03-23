<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\DashboardService;
use App\Http\Requests\Doctor\DashboardRequest;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Display the doctor dashboard.
     *
     * @param DashboardRequest $request
     * @return JsonResponse
     */
    public function index(DashboardRequest $request): JsonResponse
    {
        $doctorId = auth()->id();
        
        // $request->validated() can be passed to service if there are filters
        $dashboardData = $this->dashboardService->getDashboardData($doctorId);

        return response()->json($dashboardData);
    }
}
