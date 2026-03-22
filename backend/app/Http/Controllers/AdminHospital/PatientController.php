<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StorePatientRequest;
use App\Http\Requests\AdminHospital\UpdatePatientRequest;
use App\Services\AdminHospital\PatientService;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    protected $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $patients = $this->patientService->getPatients($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($patients);
    }

    public function store(StorePatientRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $patient = $this->patientService->createPatient($request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Pasien berhasil didaftarkan',
            'data' => $patient
        ], 201);
    }

    public function show($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $patient = $this->patientService->getPatientById($id, $hospitalId);

        return response()->json($patient);
    }

    public function update(UpdatePatientRequest $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $patient = $this->patientService->updatePatient($id, $request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Data pasien berhasil diperbarui',
            'data' => $patient
        ]);
    }

    public function destroy($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $this->patientService->deletePatient($id, $hospitalId);

        return response()->json([
            'message' => 'Data pasien berhasil dihapus'
        ]);
    }
}
