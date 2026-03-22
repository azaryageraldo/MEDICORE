<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\MonitoringService;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    protected $monitoringService;

    public function __construct(MonitoringService $monitoringService)
    {
        $this->monitoringService = $monitoringService;
    }

    public function getActivityLogs(Request $request)
    {
        $logs = $this->monitoringService->getActivityLogs(
            $request->all(),
            $request->get('per_page', 15)
        );

        return response()->json($logs);
    }

    public function getLoginHistory(Request $request)
    {
        $logs = $this->monitoringService->getLoginHistory(
            $request->all(),
            $request->get('per_page', 15)
        );

        return response()->json($logs);
    }

    public function getErrorLogs(Request $request)
    {
        $logs = $this->monitoringService->getErrorLogs(
            $request->all(),
            $request->get('per_page', 15)
        );

        return response()->json($logs);
    }

    public function deleteErrorLog($id)
    {
        $this->monitoringService->deleteErrorLog($id);
        return response()->json(['message' => 'Error log berhasil dihapus']);
    }

    public function clearErrorLogs()
    {
        $this->monitoringService->clearAllErrorLogs();
        return response()->json(['message' => 'Semua error log berhasil dibersihkan']);
    }
}
