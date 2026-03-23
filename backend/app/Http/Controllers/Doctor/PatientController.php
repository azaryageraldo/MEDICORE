<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\PatientService;
use App\Http\Requests\Doctor\GetPatientsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    protected PatientService $patientService;

    public function __construct(PatientService $patientService)
    {
        $this->patientService = $patientService;
    }

    /**
     * Get a list of patients.
     */
    public function index(GetPatientsRequest $request): JsonResponse
    {
        $hospitalId = auth()->user()->hospital_id;
        $doctorId = auth()->id();
        $filters = $request->only('search');
        $perPage = $request->input('per_page', 10);

        $patients = $this->patientService->getPatients($hospitalId, $doctorId, $filters, $perPage);

        return response()->json($patients);
    }

    /**
     * Get patient details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $doctorId = auth()->id();
            $ipAddress = $request->ip();

            $patient = $this->patientService->getPatientDetails($id, $hospitalId, $doctorId, $ipAddress);

            return response()->json($patient);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal mengambil detail pasien.',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Get patient's medical history.
     */
    public function history(Request $request, int $id): JsonResponse
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $doctorId = auth()->id();
            $ipAddress = $request->ip();
            $filters = $request->only('search');
            $perPage = $request->input('per_page', 10);

            $history = $this->patientService->getPatientMedicalHistory($id, $hospitalId, $doctorId, $filters, $perPage, $ipAddress);

            return response()->json($history);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal mengambil riwayat medis pasien.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
