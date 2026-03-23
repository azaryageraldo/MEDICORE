<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\QueueService;
use App\Http\Requests\Doctor\UpdateQueueStatusRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    protected QueueService $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    /**
     * Get real-time patient queue for the logged-in doctor.
     */
    public function index(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;

        $queue = $this->queueService->getTodayQueue($doctorId, $hospitalId);

        return response()->json($queue);
    }

    /**
     * Call a patient from the queue.
     */
    public function callPatient(Request $request, $id): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $appointment = $this->queueService->callPatient($id, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Berhasil memanggil pasien.',
                'data' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal memanggil pasien.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the queue status (e.g., mark as completed).
     */
    public function updateStatus(UpdateQueueStatusRequest $request, $id): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $appointment = $this->queueService->updateStatus($id, $request->status, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Status antrian berhasil diperbarui.',
                'data' => $appointment
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal memperbarui status.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
