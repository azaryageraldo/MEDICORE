<?php

namespace App\Http\Controllers\Nurse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nurse\UpdateQueueStatusRequest;
use App\Services\Nurse\QueueService;
use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Models\User;

class QueueController extends Controller
{
    protected $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $queues = $this->queueService->getTodayQueue($hospitalId, $request->all(), $request->per_page ?? 10);

        // Fetch doctors for filter
        $doctors = User::where('hospital_id', $hospitalId)->where('role', 'doctor')->select('id', 'name')->get();

        ActivityLog::create([
            'user_id' => $userId,
            'hospital_id' => $hospitalId,
            'action' => 'viewed',
            'model' => 'Appointment',
            'description' => "Perawat melihat daftar antrian pasien",
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'queues' => $queues,
            'doctors' => $doctors
        ]);
    }

    public function callPatient(Request $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $appointment = $this->queueService->callPatient($id, $hospitalId, $userId);

        return response()->json([
            'message' => "Pasien {$appointment->patient->name} berhasil dipanggil",
            'data' => $appointment
        ]);
    }

    public function updateStatus(UpdateQueueStatusRequest $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $appointment = $this->queueService->updateStatus($id, $request->status, $hospitalId, $userId);

        return response()->json([
            'message' => "Status antrian berhasil diubah menjadi {$appointment->status}",
            'data' => $appointment
        ]);
    }
}
