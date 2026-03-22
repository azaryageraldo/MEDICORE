<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreDoctorRequest;
use App\Http\Requests\AdminHospital\UpdateDoctorRequest;
use App\Services\AdminHospital\DoctorService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DoctorController extends Controller
{
    protected $doctorService;

    public function __construct(DoctorService $doctorService)
    {
        $this->doctorService = $doctorService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $doctors = $this->doctorService->getDoctors($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($doctors);
    }

    public function store(StoreDoctorRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $doctor = $this->doctorService->createDoctor($request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Dokter berhasil ditambahkan',
            'data' => $doctor
        ], 201);
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $doctor = $this->doctorService->getDoctorById($id, $hospitalId);
            return response()->json($doctor);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function update(UpdateDoctorRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $doctor = $this->doctorService->updateDoctor($id, $request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Data dokter berhasil diperbarui',
                'data' => $doctor
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }

    public function destroy($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $this->doctorService->deleteDoctor($id, $hospitalId);

            return response()->json([
                'message' => 'Dokter berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
    }
}
