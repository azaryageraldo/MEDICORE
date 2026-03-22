<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\AuditFilterRequest;
use App\Services\AdminHospital\AuditService;
use Illuminate\Http\JsonResponse;

class AuditController extends Controller
{
    protected $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index(AuditFilterRequest $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        $data = $this->auditService->getAuditLogs(
            $hospitalId,
            $request->type,
            $request->start_date,
            $request->end_date
        );

        return response()->json($data);
    }
}
