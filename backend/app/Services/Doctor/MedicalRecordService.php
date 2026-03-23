<?php

namespace App\Services\Doctor;

use App\Models\MedicalRecord;
use App\Models\Appointment;
use App\Models\ActivityLog;
use App\Models\MedicalRecordAttachment;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;

class MedicalRecordService
{
    /**
     * Get a paginated list of medical records for this doctor.
     */
    public function getRecords(int $doctorId, int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = MedicalRecord::with(['patient', 'appointment'])
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get appointments for this doctor that do NOT have a medical record yet.
     */
    public function getAppointmentsWithoutEMR(int $doctorId, int $hospitalId): \Illuminate\Database\Eloquent\Collection
    {
        return Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->whereNotIn('id', MedicalRecord::where('doctor_id', $doctorId)->pluck('appointment_id'))
            ->whereIn('status', ['in_progress', 'completed']) // Typically EMR is filled during or after
            ->orderBy('appointment_date', 'desc')
            ->limit(20) // Limit to recent
            ->get();
    }

    /**
     * Store a new EMR.
     */
    public function storeRecord(array $data, array $attachments, int $doctorId, int $hospitalId, string $ipAddress): MedicalRecord
    {
        $data['doctor_id'] = $doctorId;
        $data['hospital_id'] = $hospitalId;
        $data['created_by'] = $doctorId;

        $record = MedicalRecord::create($data);

        // Handle Attachments
        if (!empty($attachments)) {
            foreach ($attachments as $file) {
                $path = $file->store('emr_attachments', 'public');
                MedicalRecordAttachment::create([
                    'medical_record_id' => $record->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'uploaded_by' => $doctorId,
                ]);
            }
        }

        // Log Activity
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'CREATE_EMR',
            'model' => 'MedicalRecord',
            'model_id' => $record->id,
            'description' => "Dokter membuat EMR baru untuk pasien (Appointment ID: {$record->appointment_id})",
            'ip_address' => $ipAddress,
        ]);

        return $record->load('attachments');
    }

    /**
     * Update an existing EMR.
     */
    public function updateRecord(int $recordId, array $data, array $attachments, int $doctorId, int $hospitalId, string $ipAddress): MedicalRecord
    {
        $record = MedicalRecord::where('id', $recordId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        $data['updated_by'] = $doctorId;
        $record->update($data);

        // Handle Attachments
        if (!empty($attachments)) {
            foreach ($attachments as $file) {
                $path = $file->store('emr_attachments', 'public');
                MedicalRecordAttachment::create([
                    'medical_record_id' => $record->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'uploaded_by' => $doctorId,
                ]);
            }
        }

        // Log Activity
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'UPDATE_EMR',
            'model' => 'MedicalRecord',
            'model_id' => $record->id,
            'description' => "Dokter memperbarui EMR pasien",
            'ip_address' => $ipAddress,
        ]);

        return $record->load('attachments');
    }

    /**
     * Get specific EMR details.
     */
    public function getRecordDetails(int $recordId, int $doctorId, int $hospitalId): MedicalRecord
    {
        return MedicalRecord::with(['patient', 'appointment', 'attachments'])
            ->where('id', $recordId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();
    }
    
    /**
     * Delete an attachment.
     */
    public function deleteAttachment(int $attachmentId, int $doctorId, int $hospitalId, string $ipAddress): bool
    {
        $attachment = MedicalRecordAttachment::where('id', $attachmentId)
            ->whereHas('medicalRecord', function($q) use ($doctorId, $hospitalId) {
                $q->where('doctor_id', $doctorId)->where('hospital_id', $hospitalId);
            })->firstOrFail();
            
        Storage::disk('public')->delete($attachment->file_path);
        
        $recordId = $attachment->medical_record_id;
        $fileName = $attachment->file_name;
        
        $deleted = $attachment->delete();
        
        if ($deleted) {
            ActivityLog::create([
                'user_id' => $doctorId,
                'hospital_id' => $hospitalId,
                'action' => 'DELETE_EMR_ATTACHMENT',
                'model' => 'MedicalRecord',
                'model_id' => $recordId,
                'description' => "Dokter menghapus lampiran EMR: {$fileName}",
                'ip_address' => $ipAddress,
            ]);
        }
        
        return $deleted;
    }
}
