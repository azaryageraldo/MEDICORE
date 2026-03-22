<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreMedicalRecordRequest;
use App\Http\Requests\AdminHospital\UpdateMedicalRecordRequest;
use App\Services\AdminHospital\MedicalRecordService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MedicalRecordController extends Controller
{
    protected $medicalRecordService;

    public function __construct(MedicalRecordService $medicalRecordService)
    {
        $this->medicalRecordService = $medicalRecordService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $records = $this->medicalRecordService->getMedicalRecords($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($records);
    }

    public function store(StoreMedicalRecordRequest $request)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $userId = auth()->id();
            $attachments = $request->hasFile('attachments') ? $request->file('attachments') : [];

            $record = $this->medicalRecordService->createMedicalRecord($request->validated(), $hospitalId, $userId, $attachments);

            return response()->json([
                'message' => 'Rekam Medis (EMR) berhasil disimpan',
                'data' => $record
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal menyimpan EMR', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $record = $this->medicalRecordService->getMedicalRecordById($id, $hospitalId);
            return response()->json($record);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }

    public function update(UpdateMedicalRecordRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $userId = auth()->id();
            $attachments = $request->hasFile('attachments') ? $request->file('attachments') : [];

            $record = $this->medicalRecordService->updateMedicalRecord($id, $request->validated(), $hospitalId, $userId, $attachments);

            return response()->json([
                'message' => 'Rekam Medis (EMR) berhasil diperbarui',
                'data' => $record
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal memperbarui EMR', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $this->medicalRecordService->deleteMedicalRecord($id, $hospitalId);

            return response()->json([
                'message' => 'Data rekam medis berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }
}
