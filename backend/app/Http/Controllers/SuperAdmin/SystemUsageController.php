<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SystemUsageRequest;
use App\Services\SuperAdmin\SystemUsageService;

class SystemUsageController extends Controller
{
    protected $systemUsageService;

    public function __construct(SystemUsageService $systemUsageService)
    {
        $this->systemUsageService = $systemUsageService;
    }

    public function getStatistics(SystemUsageRequest $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->systemUsageService->getOverallStatistics()
        ]);
    }

    public function getHospitalActivity(SystemUsageRequest $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->systemUsageService->getHospitalActivity()
        ]);
    }
}
