<?php

namespace App\Services\Nurse;

use App\Models\Appointment;
use App\Models\Triage;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TriageService
{
    /**
     * Get paginated appointments for today with their triage data.
     */
    public function getTodayAppointmentsWithTriage(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Appointment::with(['patient', 'doctor', 'triage'])
            ->where('hospital_id', $hospitalId)
            ->whereDate('appointment_date', Carbon::today());

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'done') {
                $query->whereHas('triage');
            } elseif ($filters['status'] === 'pending') {
                $query->whereDoesntHave('triage');
            }
        }

        return $query->orderBy('queue_number', 'asc')->paginate($perPage);
    }

    /**
     * Store or update triage data for an appointment.
     */
    public function upsertTriage(array $data, int $hospitalId, int $userId)
    {
        return DB::transaction(function () use ($data, $hospitalId, $userId) {
            $appointment = Appointment::where('hospital_id', $hospitalId)
                ->where('id', $data['appointment_id'])
                ->firstOrFail();

            $isUpdate = Triage::where('appointment_id', $data['appointment_id'])->exists();

            $triage = Triage::updateOrCreate(
                ['appointment_id' => $data['appointment_id']],
                [
                    'hospital_id' => $hospitalId,
                    'patient_id' => $appointment->patient_id,
                    'blood_pressure' => $data['blood_pressure'] ?? null,
                    'temperature' => $data['temperature'] ?? null,
                    'heart_rate' => $data['heart_rate'] ?? null,
                    'complaint' => $data['complaint'] ?? null,
                    'created_by' => $userId,
                ]
            );

            // Update complaint on the appointment as well for synchronization
            if (!empty($data['complaint'])) {
                $appointment->update(['complaint' => $data['complaint']]);
            }

            $action = $isUpdate ? 'updated' : 'created';
            $descAction = $isUpdate ? 'memperbarui' : 'menginput';

            ActivityLog::create([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'action' => $action,
                'model' => 'Triage',
                'model_id' => $triage->id,
                'description' => "Perawat {$descAction} data Triage untuk pasien: {$appointment->patient->name}",
                'ip_address' => request()->ip(),
            ]);

            return $triage->load('patient', 'appointment');
        });
    }
}
