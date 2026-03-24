<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePrescriptionStatusRequest;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    protected PrescriptionService $service;

    public function __construct(PrescriptionService $service)
    {
        $this->service = $service;
    }

    /**
     * Get list of prescriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $filters = $request->only(['search', 'status', 'per_page']);
        $prescriptions = $this->service->getPrescriptions($hospitalId, $filters);

        return response()->json($prescriptions);
    }

    /**
     * Get single prescription details.
     */
    public function show(int $id): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $prescription = $this->service->getPrescription($id, $hospitalId);
            return response()->json($prescription);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Prescription not found or access denied.'], 404);
        }
    }

    /**
     * Update prescription status.
     */
    public function update(UpdatePrescriptionStatusRequest $request, int $id): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $prescription = $this->service->updateStatus($id, $request->validated(), $hospitalId);
            return response()->json([
                'message' => 'Status resep berhasil diperbarui.',
                'data' => $prescription
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
