<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\HospitalService;
use App\Http\Requests\SuperAdmin\StoreHospitalRequest;
use App\Http\Requests\SuperAdmin\UpdateHospitalRequest;

class HospitalController extends Controller
{
    protected $hospitalService;

    public function __construct(HospitalService $hospitalService)
    {
        $this->hospitalService = $hospitalService;
    }

    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->hospitalService->getAllHospitals()
        ]);
    }

    public function store(StoreHospitalRequest $request)
    {
        try {
            $hospital = $this->hospitalService->createHospital($request->validated());

            return response()->json([
                'status' => 'success',
                'message' => 'Rumah sakit berhasil ditambahkan beserta admin utamanya',
                'data' => $hospital
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambahkan rumah sakit: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(string $id)
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->hospitalService->getHospitalById($id)
        ]);
    }

    public function update(UpdateHospitalRequest $request, string $id)
    {
        try {
            $hospital = $this->hospitalService->updateHospital($id, $request->validated());
            
            return response()->json([
                'status' => 'success',
                'message' => 'Data rumah sakit berhasil diperbarui',
                'data' => $hospital
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui rumah sakit: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        $this->hospitalService->deleteHospital($id);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Rumah sakit berhasil dihapus'
        ]);
    }

    public function list()
    {
        return response()->json($this->hospitalService->getSimpleList());
    }
}
