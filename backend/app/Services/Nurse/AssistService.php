<?php

namespace App\Services\Nurse;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AssistService
{
    /**
     * Get paginated appointments for doctor assist (in_progress or pending).
     */
    public function getAssistAppointments(int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Appointment::with(['patient', 'doctor', 'medicalRecord'])
            ->where('hospital_id', $hospitalId)
            ->whereDate('appointment_date', Carbon::today())
            ->whereIn('status', ['pending', 'scheduled', 'in_progress']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['doctor_id']) && $filters['doctor_id'] !== 'all') {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        return $query->orderBy('queue_number', 'asc')->paginate($perPage);
    }

    /**
     * Update appointment status and input initial actions into Medical Record.
     */
    public function submitAssist(int $appointmentId, array $data, int $hospitalId, int $userId): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $data, $hospitalId, $userId) {
            $appointment = Appointment::with(['patient', 'doctor', 'medicalRecord'])
                ->where('id', $appointmentId)
                ->where('hospital_id', $hospitalId)
                ->firstOrFail();

            // Update status if provided
            if (!empty($data['status'])) {
                $oldStatus = $appointment->status;
                $appointment->status = $data['status'];
                $appointment->save();

                if ($oldStatus !== $data['status']) {
                    ActivityLog::create([
                        'user_id' => $userId,
                        'hospital_id' => $hospitalId,
                        'action' => 'updated',
                        'model' => 'Appointment',
                        'model_id' => $appointment->id,
                        'description' => "Perawat mengupdate status pasien {$appointment->patient->name} menjadi {$data['status']}",
                        'ip_address' => request()->ip(),
                    ]);
                }
            }

            // Input initial actions into MedicalRecord (Tindakan Awal)
            if (!empty($data['action_taken']) || !empty($data['subjective']) || !empty($data['objective'])) {
                $record = MedicalRecord::updateOrCreate(
                    [
                        'appointment_id' => $appointment->id,
                        'hospital_id' => $hospitalId,
                    ],
                    [
                        'patient_id' => $appointment->patient_id,
                        'doctor_id' => $appointment->doctor_id,
                        'subjective' => $data['subjective'] ?? ($appointment->medicalRecord->subjective ?? null),
                        'objective' => $data['objective'] ?? ($appointment->medicalRecord->objective ?? null),
                        'action_taken' => $data['action_taken'] ?? ($appointment->medicalRecord->action_taken ?? null),
                        'updated_by' => $userId,
                    ]
                );

                ActivityLog::create([
                    'user_id' => $userId,
                    'hospital_id' => $hospitalId,
                    'action' => 'updated',
                    'model' => 'MedicalRecord',
                    'model_id' => $record->id,
                    'description' => "Perawat menginput tindakan awal/data EMR untuk pasien {$appointment->patient->name}",
                    'ip_address' => request()->ip(),
                ]);
            }

            return $appointment->load('medicalRecord');
        });
    }
}
