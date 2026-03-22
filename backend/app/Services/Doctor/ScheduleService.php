<?php

namespace App\Services\Doctor;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    /**
     * Get the practice schedule for the authenticated doctor.
     */
    public function getMySchedule(int $doctorId, int $hospitalId)
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->orderBy('day')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Get appointments assigned to the authenticated doctor with optional filters.
     */
    public function getMyAppointments(int $doctorId, int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Appointment::with(['patient'])->where('doctor_id', $doctorId)->where('hospital_id', $hospitalId);

        if (!empty($filters['date'])) {
            $query->whereDate('appointment_date', $filters['date']);
        } else {
            // Default to today if no date is specified
            $query->whereDate('appointment_date', Carbon::today());
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%')
                      ->orWhere('medical_record_number', 'like', '%' . $search . '%');
                })->orWhere('complaint', 'like', '%' . $search . '%');
            });
        }

        return $query->orderBy('queue_number', 'asc')->paginate($perPage);
    }

    /**
     * Update an appointment status (e.g., from scheduled to completed).
     */
    public function updateAppointmentStatus(int $appointmentId, string $status, int $doctorId, int $hospitalId)
    {
        $appointment = Appointment::where('id', $appointmentId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        $validStatuses = ['scheduled', 'completed', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            throw ValidationException::withMessages(['status' => 'Status tidak valid.']);
        }

        $appointment->update(['status' => $status]);

        return $appointment;
    }
}
