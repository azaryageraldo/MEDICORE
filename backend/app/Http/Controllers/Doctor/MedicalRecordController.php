<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\MedicalRecordService;
use App\Http\Requests\Doctor\StoreMedicalRecordRequest;
use App\Http\Requests\Doctor\UpdateMedicalRecordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    protected MedicalRecordService $emrService;

    public function __construct(MedicalRecordService $emrService)
    {
        $this->emrService = $emrService;
    }

    /**
     * Get a list of medical records created by this doctor.
     */
    public function index(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;
        $filters = $request->only('search');
        $perPage = $request->input('per_page', 10);

        $records = $this->emrService->getRecords($doctorId, $hospitalId, $filters, $perPage);

        return response()->json($records);
    }

    /**
     * Get appointments that need an EMR.
     */
    public function getPendingAppointments(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;

        $appointments = $this->emrService->getAppointmentsWithoutEMR($doctorId, $hospitalId);

        return response()->json($appointments);
    }

    /**
     * Store a new medical record.
     */
    public function store(StoreMedicalRecordRequest $request): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $data = $request->validated();
            $attachments = $request->file('attachments') ?? [];

            $record = $this->emrService->storeRecord($data, $attachments, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Rekam Medis berhasil disimpan.',
                'data' => $record
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal menyimpan Rekam Medis.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get specific medical record details.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;

            $record = $this->emrService->getRecordDetails($id, $doctorId, $hospitalId);

            return response()->json($record);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Rekam Medis tidak ditemukan.',
            ], 404);
        }
    }

    /**
     * Update an existing medical record.
     */
    public function update(UpdateMedicalRecordRequest $request, int $id): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $data = $request->validated();
            $attachments = $request->file('attachments') ?? [];

            $record = $this->emrService->updateRecord($id, $data, $attachments, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Rekam Medis berhasil diperbarui.',
                'data' => $record
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal memperbarui Rekam Medis.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete an attachment.
     */
    public function deleteAttachment(Request $request, int $attachmentId): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $this->emrService->deleteAttachment($attachmentId, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Lampiran berhasil dihapus.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal menghapus lampiran.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
