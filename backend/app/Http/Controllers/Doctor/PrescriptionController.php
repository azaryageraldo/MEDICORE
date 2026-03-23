<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\PrescriptionService;
use App\Http\Requests\Doctor\StorePrescriptionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    protected PrescriptionService $prescriptionService;

    public function __construct(PrescriptionService $prescriptionService)
    {
        $this->prescriptionService = $prescriptionService;
    }

    /**
     * List all prescriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;
        $filters = $request->only('search');
        $perPage = $request->input('per_page', 10);

        $prescriptions = $this->prescriptionService->getPrescriptions($doctorId, $hospitalId, $filters, $perPage);

        return response()->json($prescriptions);
    }

    /**
     * Get pending EMRs without prescriptions.
     */
    public function getPending(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;

        $pending = $this->prescriptionService->getPendingEMR($doctorId, $hospitalId);

        return response()->json($pending);
    }

    /**
     * Get available medicines for search dropdown.
     */
    public function searchMedicines(Request $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;
        $search = $request->input('q', '');

        $medicines = $this->prescriptionService->getMedicines($hospitalId, $search);

        return response()->json($medicines);
    }

    /**
     * Store a new E-Prescription.
     */
    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $data = $request->validated();

            $prescription = $this->prescriptionService->createPrescription($data, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'E-Prescription berhasil dibuat dan dikirim ke Instalasi Farmasi.',
                'data' => $prescription
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal membuat E-Prescription.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
