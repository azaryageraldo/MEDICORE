<?php

namespace App\Http\Controllers\Nurse;

use App\Http\Controllers\Controller;
use App\Services\Nurse\DashboardService;
use App\Http\Requests\Nurse\DashboardRequest;
use Illuminate\Http\JsonResponse;
use App\Models\ActivityLog;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * Display the nurse dashboard.
     *
     * @param DashboardRequest $request
     * @return JsonResponse
     */
    public function index(DashboardRequest $request): JsonResponse
    {
        $user = auth()->user();
        
        $dashboardData = $this->dashboardService->getDashboardData($user->hospital_id);

        // Mencatat log aktivitas setiap kali dashboard diakses
        ActivityLog::create([
            'user_id' => $user->id,
            'hospital_id' => $user->hospital_id,
            'action' => 'viewed',
            'model' => 'Dashboard',
            'description' => 'Perawat melihat halaman dashboard utama',
            'ip_address' => request()->ip(),
        ]);

        return response()->json($dashboardData);
    }
}
