<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreNurseRequest;
use App\Http\Requests\AdminHospital\UpdateNurseRequest;
use App\Services\AdminHospital\NurseService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class NurseController extends Controller
{
    protected $nurseService;

    public function __construct(NurseService $nurseService)
    {
        $this->nurseService = $nurseService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $nurses = $this->nurseService->getNurses($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($nurses);
    }

    public function store(StoreNurseRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $nurse = $this->nurseService->createNurse($request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Perawat berhasil ditambahkan',
            'data' => $nurse
        ], 201);
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $nurse = $this->nurseService->getNurseById($id, $hospitalId);
            return response()->json($nurse);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function update(UpdateNurseRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $nurse = $this->nurseService->updateNurse($id, $request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Data perawat berhasil diperbarui',
                'data' => $nurse
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function destroy($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $this->nurseService->deleteNurse($id, $hospitalId);

            return response()->json([
                'message' => 'Perawat berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }
}
