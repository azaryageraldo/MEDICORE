<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreMedicineRequest;
use App\Http\Requests\AdminHospital\UpdateMedicineRequest;
use App\Services\AdminHospital\PharmacyService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PharmacyController extends Controller
{
    protected $pharmacyService;

    public function __construct(PharmacyService $pharmacyService)
    {
        $this->pharmacyService = $pharmacyService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $medicines = $this->pharmacyService->getMedicines($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($medicines);
    }

    public function store(StoreMedicineRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $medicine = $this->pharmacyService->createMedicine($request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Obat berhasil ditambahkan ke inventory',
            'data' => $medicine
        ], 201);
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $medicine = $this->pharmacyService->getMedicineById($id, $hospitalId);
            return response()->json($medicine);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }

    public function update(UpdateMedicineRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $medicine = $this->pharmacyService->updateMedicine($id, $request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Data inventory obat berhasil diperbarui',
                'data' => $medicine
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }

    public function destroy($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $this->pharmacyService->deleteMedicine($id, $hospitalId);

            return response()->json([
                'message' => 'Obat berhasil dihapus dari inventory'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }
}
