<?php

namespace App\Http\Controllers\Nurse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nurse\StorePatientRequest;
use App\Http\Requests\Nurse\UpdatePatientRequest;
use App\Services\Nurse\PatientService;
use Illuminate\Http\Request;
use App\Models\ActivityLog;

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
        $userId = auth()->id();
        $patients = $this->patientService->getPatients($hospitalId, $request->all(), $request->per_page ?? 10);

        ActivityLog::create([
            'user_id' => $userId,
            'hospital_id' => $hospitalId,
            'action' => 'viewed',
            'model' => 'Patient',
            'description' => "Perawat melihat daftar pasien",
            'ip_address' => request()->ip(),
        ]);

        return response()->json($patients);
    }

    public function store(StorePatientRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $patient = $this->patientService->createPatient($request->validated(), $hospitalId, $userId);

        return response()->json([
            'message' => 'Pasien berhasil didaftarkan',
            'data' => $patient
        ], 201);
    }

    public function show($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $patient = $this->patientService->getPatientById($id, $hospitalId);

        ActivityLog::create([
            'user_id' => $userId,
            'hospital_id' => $hospitalId,
            'action' => 'viewed',
            'model' => 'Patient',
            'model_id' => $patient->id,
            'description' => "Perawat melihat detail pasien: {$patient->name}",
            'ip_address' => request()->ip(),
        ]);

        return response()->json($patient);
    }

    public function update(UpdatePatientRequest $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $patient = $this->patientService->updatePatient($id, $request->validated(), $hospitalId, $userId);

        return response()->json([
            'message' => 'Data pasien berhasil diperbarui',
            'data' => $patient
        ]);
    }
}
