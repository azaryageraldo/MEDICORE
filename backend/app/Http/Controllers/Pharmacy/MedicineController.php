<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\StoreMedicineRequest;
use App\Http\Requests\Pharmacy\UpdateMedicineRequest;
use App\Services\Pharmacy\MedicineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    protected MedicineService $service;

    public function __construct(MedicineService $service)
    {
        $this->service = $service;
    }

    /**
     * Get list of medicines.
     */
    public function index(Request $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        $filters = $request->only(['search', 'category', 'stock_status', 'per_page']);
        $medicines = $this->service->getMedicines($hospitalId, $filters);

        return response()->json($medicines);
    }

    /**
     * Store a new medicine.
     */
    public function store(StoreMedicineRequest $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $medicine = $this->service->storeMedicine($request->validated(), $hospitalId);
            return response()->json([
                'message' => 'Data obat berhasil ditambahkan.',
                'data' => $medicine
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Get a single medicine.
     */
    public function show(int $id): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $medicine = $this->service->getMedicine($id, $hospitalId);
            return response()->json($medicine);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Data obat tidak ditemukan.'], 404);
        }
    }

    /**
     * Update an existing medicine.
     */
    public function update(UpdateMedicineRequest $request, int $id): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $medicine = $this->service->updateMedicine($id, $request->validated(), $hospitalId);
            return response()->json([
                'message' => 'Data obat berhasil diperbarui.',
                'data' => $medicine
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Delete a medicine.
     */
    public function destroy(int $id): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;

        if (!$hospitalId) {
            return response()->json(['message' => 'Hospital not associated with this account.'], 403);
        }

        try {
            $this->service->deleteMedicine($id, $hospitalId);
            return response()->json(['message' => 'Data obat berhasil dihapus.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal menghapus data obat.'], 422);
        }
    }
}
