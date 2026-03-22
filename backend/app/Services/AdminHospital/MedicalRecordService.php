<?php

namespace App\Services\AdminHospital;

use App\Models\MedicalRecord;
use App\Models\MedicalRecordAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalRecordService
{
    /**
     * Get paginated EMRs with filters.
     */
    public function getMedicalRecords(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = MedicalRecord::with(['patient', 'doctor', 'creator', 'updater', 'attachments'])
            ->where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%')
                       ->orWhere('medical_record_number', 'like', '%' . $search . '%');
                })->orWhereHas('doctor', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                });
            });
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create an EMR with transactional file attachment support.
     */
    public function createMedicalRecord(array $data, int $hospitalId, int $userId, $attachments = [])
    {
        DB::beginTransaction();
        try {
            $recordData = [
                'hospital_id'       => $hospitalId,
                'patient_id'        => $data['patient_id'],
                'doctor_id'         => $data['doctor_id'],
                'appointment_id'    => $data['appointment_id'],
                'initial_complaint' => $data['initial_complaint'] ?? null,
                'subjective'        => $data['subjective'] ?? null,
                'objective'         => $data['objective'] ?? null,
                'assessment'        => $data['assessment'] ?? null,
                'plan'              => $data['plan'] ?? null,
                'diagnosis'         => $data['diagnosis'] ?? null,
                'icd10_code'        => $data['icd10_code'] ?? null,
                'action_taken'      => $data['action_taken'] ?? null,
                'icd9_code'         => $data['icd9_code'] ?? null,
                'created_by'        => $userId,
            ];

            $record = MedicalRecord::create($recordData);

            if (!empty($attachments)) {
                foreach ($attachments as $file) {
                    $path = $file->store('emr_attachments', 'public');
                    MedicalRecordAttachment::create([
                        'medical_record_id' => $record->id,
                        'file_path'         => $path,
                        'file_name'         => $file->getClientOriginalName(),
                        'file_type'         => $file->getClientOriginalExtension(),
                        'uploaded_by'       => $userId
                    ]);
                }
            }

            DB::commit();

            return $record->load('attachments', 'patient', 'doctor');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get a specific EMR checking hospital authorization.
     */
    public function getMedicalRecordById(int $id, int $hospitalId)
    {
        $record = MedicalRecord::with(['patient', 'doctor', 'appointment', 'attachments', 'creator', 'updater'])->findOrFail($id);

        if ($record->hospital_id !== $hospitalId) {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to EMR data']);
        }

        return $record;
    }

    /**
     * Update an EMR and attach new files.
     */
    public function updateMedicalRecord(int $id, array $data, int $hospitalId, int $userId, $attachments = [])
    {
        $record = $this->getMedicalRecordById($id, $hospitalId);

        DB::beginTransaction();
        try {
            $recordData = [
                'initial_complaint' => $data['initial_complaint'] ?? $record->initial_complaint,
                'subjective'        => $data['subjective'] ?? $record->subjective,
                'objective'         => $data['objective'] ?? $record->objective,
                'assessment'        => $data['assessment'] ?? $record->assessment,
                'plan'              => $data['plan'] ?? $record->plan,
                'diagnosis'         => $data['diagnosis'] ?? $record->diagnosis,
                'icd10_code'        => $data['icd10_code'] ?? $record->icd10_code,
                'action_taken'      => $data['action_taken'] ?? $record->action_taken,
                'icd9_code'         => $data['icd9_code'] ?? $record->icd9_code,
                'updated_by'        => $userId,
            ];

            $record->update($recordData);

            if (!empty($attachments)) {
                foreach ($attachments as $file) {
                    $path = $file->store('emr_attachments', 'public');
                    MedicalRecordAttachment::create([
                        'medical_record_id' => $record->id,
                        'file_path'         => $path,
                        'file_name'         => $file->getClientOriginalName(),
                        'file_type'         => $file->getClientOriginalExtension(),
                        'uploaded_by'       => $userId
                    ]);
                }
            }

            DB::commit();

            return $record->fresh(['attachments', 'patient', 'doctor']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete an EMR and purge files.
     */
    public function deleteMedicalRecord(int $id, int $hospitalId)
    {
        $record = $this->getMedicalRecordById($id, $hospitalId);

        // Delete attachments from storage
        foreach ($record->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        return $record->delete();
    }
}
