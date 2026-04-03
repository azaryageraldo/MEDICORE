<?php

namespace App\Http\Controllers\Nurse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nurse\UpsertTriageRequest;
use App\Services\Nurse\TriageService;
use Illuminate\Http\Request;
use App\Models\ActivityLog;

class TriageController extends Controller
{
    protected $triageService;

    public function __construct(TriageService $triageService)
    {
        $this->triageService = $triageService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $appointments = $this->triageService->getTodayAppointmentsWithTriage($hospitalId, $request->all(), $request->per_page ?? 10);

        ActivityLog::create([
            'user_id' => $userId,
            'hospital_id' => $hospitalId,
            'action' => 'viewed',
            'model' => 'Triage',
            'description' => "Perawat melihat daftar antrian untuk Triage",
            'ip_address' => request()->ip(),
        ]);

        return response()->json($appointments);
    }

    public function store(UpsertTriageRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $triage = $this->triageService->upsertTriage($request->validated(), $hospitalId, $userId);

        return response()->json([
            'message' => 'Data Triage berhasil disimpan',
            'data' => $triage
        ]);
    }
}
