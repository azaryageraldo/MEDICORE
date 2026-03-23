<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreStaffRequest;
use App\Http\Requests\AdminHospital\UpdateStaffRequest;
use App\Services\AdminHospital\StaffService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    protected $staffService;

    public function __construct(StaffService $staffService)
    {
        $this->staffService = $staffService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $staff = $this->staffService->getStaff($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($staff);
    }

    public function store(StoreStaffRequest $request)
    {
        try {
            $actor      = auth()->user();
            $hospitalId = $actor->hospital_id;
            $staff      = $this->staffService->createStaff(
                $request->validated(),
                $hospitalId,
                $actor->id,
                $hospitalId
            );

            return response()->json([
                'message' => 'Staff berhasil ditambahkan',
                'data'    => $staff
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal menambahkan staff', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $staff      = $this->staffService->getStaffById($id, $hospitalId);
            return response()->json($staff);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function update(UpdateStaffRequest $request, $id)
    {
        try {
            $actor      = auth()->user();
            $hospitalId = $actor->hospital_id;
            $staff      = $this->staffService->updateStaff(
                $id,
                $request->validated(),
                $hospitalId,
                $actor->id,
                $hospitalId
            );

            return response()->json([
                'message' => 'Data staff berhasil diperbarui',
                'data'    => $staff
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal memperbarui staff', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $actor      = auth()->user();
            $hospitalId = $actor->hospital_id;
            $this->staffService->deleteStaff($id, $hospitalId, $actor->id, $hospitalId);

            return response()->json([
                'message' => 'Staff berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }
}
