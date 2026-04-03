<?php

namespace App\Services\Nurse;

use App\Models\Appointment;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QueueService
{
    /**
     * Get paginated queue for the hospital today.
     */
    public function getTodayQueue(int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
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

        if (!empty($filters['doctor_id']) && $filters['doctor_id'] !== 'all') {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'pending') {
                $query->whereIn('status', ['pending', 'scheduled']);
            } else {
                $query->where('status', $filters['status']);
            }
        }

        return $query->orderBy('queue_number', 'asc')->paginate($perPage);
    }

    /**
     * Call a patient from the queue (Nurse calls patient to polyclinic).
     */
    public function callPatient(int $appointmentId, int $hospitalId, int $userId): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $hospitalId, $userId) {
            $appointment = Appointment::with(['patient', 'doctor'])
                ->where('id', $appointmentId)
                ->where('hospital_id', $hospitalId)
                ->firstOrFail();

            // Typically nurse calls patient to be ready for doctor, status can be 'in_progress' or kept 'pending' 
            // but we can log the action. Let's say if it's pending, we keep it but log the call.
            // Or if needed, we update to 'in_progress' (though usually doctor sets in_progress).
            // Let's just log the call action.

            ActivityLog::create([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'action' => 'called',
                'model' => 'Appointment',
                'model_id' => $appointment->id,
                'description' => "Perawat memanggil pasien: {$appointment->patient->name} (Antrian: {$appointment->queue_number}) untuk dokter {$appointment->doctor->name}",
                'ip_address' => request()->ip(),
            ]);

            return $appointment;
        });
    }

    /**
     * Update the queue status.
     */
    public function updateStatus(int $appointmentId, string $status, int $hospitalId, int $userId): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $status, $hospitalId, $userId) {
            $appointment = Appointment::with(['patient'])
                ->where('id', $appointmentId)
                ->where('hospital_id', $hospitalId)
                ->firstOrFail();

            $oldStatus = $appointment->status;
            $appointment->status = $status;
            $appointment->save();

            ActivityLog::create([
                'user_id' => $userId,
                'hospital_id' => $hospitalId,
                'action' => 'updated',
                'model' => 'Appointment',
                'model_id' => $appointment->id,
                'description' => "Perawat mengubah status antrian pasien {$appointment->patient->name} dari {$oldStatus} menjadi {$status}",
                'ip_address' => request()->ip(),
            ]);

            return $appointment;
        });
    }
}
