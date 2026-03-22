<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\DashboardRequest;
use App\Services\AdminHospital\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Get dashboard statistics for Admin Hospital.
     */
    public function index(DashboardRequest $request): JsonResponse
    {
        try {
            $hospitalId = $request->user()->hospital_id;
            
            if (!$hospitalId) {
                return response()->json(['message' => 'Hospital not found for this user.'], 404);
            }

            $data = $this->dashboardService->getDashboardData($hospitalId);

            return response()->json($data);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 404);
        }
    }
}
