<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreMedicalRecordRequest;
use App\Http\Requests\AdminHospital\UpdateMedicalRecordRequest;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class MedicalRecordController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = MedicalRecord::with(['patient', 'doctor', 'creator', 'updater', 'attachments'])
            ->where('hospital_id', $hospitalId);

        // Search by patient name, MRN, or doctor name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%')
                       ->orWhere('medical_record_number', 'like', '%' . $search . '%');
                })->orWhereHas('doctor', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                });
            });
        }

        $records = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($records);
    }

    public function store(StoreMedicalRecordRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $data = $request->validated();
        
        DB::beginTransaction();
        try {
            $recordData = [
                'hospital_id' => $hospitalId,
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'],
                'appointment_id' => $data['appointment_id'],
                'initial_complaint' => $data['initial_complaint'] ?? null,
                'subjective' => $data['subjective'] ?? null,
                'objective' => $data['objective'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'plan' => $data['plan'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'icd10_code' => $data['icd10_code'] ?? null,
                'action_taken' => $data['action_taken'] ?? null,
                'icd9_code' => $data['icd9_code'] ?? null,
                'created_by' => $userId,
            ];

            $record = MedicalRecord::create($recordData);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('emr_attachments', 'public');
                    MedicalRecordAttachment::create([
                        'medical_record_id' => $record->id,
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientOriginalExtension(),
                        'uploaded_by' => $userId
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Rekam Medis (EMR) berhasil disimpan',
                'data' => $record->load('attachments', 'patient', 'doctor')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menyimpan EMR', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $record = MedicalRecord::with(['patient', 'doctor', 'appointment', 'attachments', 'creator', 'updater'])->findOrFail($id);

        if ($record->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($record);
    }

    public function update(UpdateMedicalRecordRequest $request, $id)
    {
        $record = MedicalRecord::findOrFail($id);
        $userId = auth()->id();

        if ($record->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validated();
        
        DB::beginTransaction();
        try {
            $recordData = [
                'initial_complaint' => $data['initial_complaint'] ?? $record->initial_complaint,
                'subjective' => $data['subjective'] ?? $record->subjective,
                'objective' => $data['objective'] ?? $record->objective,
                'assessment' => $data['assessment'] ?? $record->assessment,
                'plan' => $data['plan'] ?? $record->plan,
                'diagnosis' => $data['diagnosis'] ?? $record->diagnosis,
                'icd10_code' => $data['icd10_code'] ?? $record->icd10_code,
                'action_taken' => $data['action_taken'] ?? $record->action_taken,
                'icd9_code' => $data['icd9_code'] ?? $record->icd9_code,
                'updated_by' => $userId,
            ];

            $record->update($recordData);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('emr_attachments', 'public');
                    MedicalRecordAttachment::create([
                        'medical_record_id' => $record->id,
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_type' => $file->getClientOriginalExtension(),
                        'uploaded_by' => $userId
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Rekam Medis (EMR) berhasil diperbarui',
                'data' => $record->fresh(['attachments', 'patient', 'doctor'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal memperbarui EMR', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $record = MedicalRecord::findOrFail($id);

        if ($record->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete attachments from storage
        foreach ($record->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $record->delete();

        return response()->json([
            'message' => 'Data rekam medis berhasil dihapus'
        ]);
    }
}
