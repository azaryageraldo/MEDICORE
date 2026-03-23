<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\ConsultationHistoryService;
use App\Http\Requests\Doctor\GetConsultationHistoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsultationHistoryController extends Controller
{
    protected ConsultationHistoryService $historyService;

    public function __construct(ConsultationHistoryService $historyService)
    {
        $this->historyService = $historyService;
    }

    /**
     * Get a list of consultation history
     */
    public function index(GetConsultationHistoryRequest $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;
        $filters = $request->only(['search', 'date']);
        $perPage = $request->input('per_page', 10);

        $history = $this->historyService->getHistory($doctorId, $hospitalId, $filters, $perPage);

        return response()->json($history);
    }

    /**
     * Get details of a specific consultation
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $consultation = $this->historyService->getConsultationDetails($id, $doctorId, $hospitalId, $ipAddress);

            return response()->json($consultation);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal mengambil detail konsultasi.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
