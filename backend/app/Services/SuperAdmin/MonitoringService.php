<?php

namespace App\Services\SuperAdmin;

use App\Models\ActivityLog;
use App\Models\ErrorLog;

class MonitoringService
{
    public function getActivityLogs(array $filters, int $perPage = 15)
    {
        $query = ActivityLog::with(['user', 'hospital'])
            ->whereNotIn('action', ['login', 'logout'])
            ->orderBy('created_at', 'desc');

        if (isset($filters['hospital_id'])) {
            $query->where('hospital_id', $filters['hospital_id']);
        }

        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        return $query->paginate($perPage);
    }

    public function getLoginHistory(array $filters, int $perPage = 15)
    {
        $query = ActivityLog::with(['user', 'hospital'])
            ->whereIn('action', ['login', 'logout'])
            ->orderBy('created_at', 'desc');

        if (isset($filters['hospital_id'])) {
            $query->where('hospital_id', $filters['hospital_id']);
        }

        return $query->paginate($perPage);
    }

    public function getErrorLogs(array $filters, int $perPage = 15)
    {
        $query = ErrorLog::with(['user', 'hospital'])
            ->orderBy('created_at', 'desc');

        if (isset($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        return $query->paginate($perPage);
    }

    public function deleteErrorLog(string $id)
    {
        $log = ErrorLog::findOrFail($id);
        return $log->delete();
    }

    public function clearAllErrorLogs()
    {
        return ErrorLog::truncate();
    }
}
