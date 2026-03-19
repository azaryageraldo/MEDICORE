<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ErrorLog;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    /**
     * Get Activity Logs
     */
    public function getActivityLogs(Request $request)
    {
        $query = ActivityLog::with(['user', 'hospital'])
            ->whereNotIn('action', ['login', 'logout'])
            ->orderBy('created_at', 'desc');

        if ($request->has('hospital_id')) {
            $query->where('hospital_id', $request->hospital_id);
        }

        if ($request->has('action')) {
            $query->where('action', $request->action);
        }

        $logs = $query->paginate($request->get('per_page', 15));

        return response()->json($logs);
    }

    /**
     * Get Login History
     */
    public function getLoginHistory(Request $request)
    {
        $query = ActivityLog::with(['user', 'hospital'])
            ->whereIn('action', ['login', 'logout'])
            ->orderBy('created_at', 'desc');

        if ($request->has('hospital_id')) {
            $query->where('hospital_id', $request->hospital_id);
        }

        $logs = $query->paginate($request->get('per_page', 15));

        return response()->json($logs);
    }

    /**
     * Get Error Logs
     */
    public function getErrorLogs(Request $request)
    {
        $query = ErrorLog::with(['user', 'hospital'])
            ->orderBy('created_at', 'desc');

        if ($request->has('level')) {
            $query->where('level', $request->level);
        }

        $logs = $query->paginate($request->get('per_page', 15));

        return response()->json($logs);
    }

    /**
     * Delete Error Log
     */
    public function deleteErrorLog($id)
    {
        $log = ErrorLog::findOrFail($id);
        $log->delete();

        return response()->json(['message' => 'Error log berhasil dihapus']);
    }

    /**
     * Clear all error logs
     */
    public function clearErrorLogs()
    {
        ErrorLog::truncate();
        return response()->json(['message' => 'Semua error log berhasil dibersihkan']);
    }
}
