<?php

namespace App\Services\Doctor;

use App\Models\Appointment;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class QueueService
{
    /**
     * Get the real-time queue for the logged-in doctor for today.
     */
    public function getTodayQueue(int $doctorId, int $hospitalId): Collection
    {
        return Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->whereDate('appointment_date', Carbon::today())
            ->whereIn('status', ['pending', 'scheduled', 'in_progress']) // Only active queues
            ->orderBy('queue_number', 'asc')
            ->get();
    }

    /**
     * Call a patient from the queue.
     */
    public function callPatient(int $appointmentId, int $doctorId, int $hospitalId, string $ipAddress): Appointment
    {
        $appointment = Appointment::with('patient')
            ->where('id', $appointmentId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        // Update status to indicate the patient is currently being handled
        if (in_array($appointment->status, ['pending', 'scheduled'])) {
            $appointment->status = 'in_progress';
            $appointment->save();
        }

        // Log activity
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'CALL_PATIENT',
            'model' => 'Appointment',
            'model_id' => $appointment->id,
            'description' => "Dokter memanggil pasien: {$appointment->patient->name} (Antrian: {$appointment->queue_number})",
            'ip_address' => $ipAddress,
        ]);

        return $appointment;
    }

    /**
     * Update the queue status (e.g. mark as completed or cancelled).
     */
    public function updateStatus(int $appointmentId, string $status, int $doctorId, int $hospitalId, string $ipAddress): Appointment
    {
        $appointment = Appointment::with('patient')
            ->where('id', $appointmentId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        $oldStatus = $appointment->status;
        $appointment->status = $status;
        $appointment->save();

        // Log activity
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'UPDATE_QUEUE_STATUS',
            'model' => 'Appointment',
            'model_id' => $appointment->id,
            'description' => "Dokter memperbarui status antrian pasien {$appointment->patient->name} dari {$oldStatus} menjadi {$status}",
            'ip_address' => $ipAddress,
        ]);

        return $appointment;
    }
}
