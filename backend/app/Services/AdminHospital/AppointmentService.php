<?php

namespace App\Services\AdminHospital;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    /**
     * Get paginated appointments with filters.
     */
    public function getAppointments(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Appointment::with(['patient', 'doctor', 'schedule'])->where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                })->orWhereHas('doctor', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                })->orWhere('complaint', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('appointment_date', $filters['date']);
        }

        return $query->orderBy('appointment_date', 'asc')->paginate($perPage);
    }

    /**
     * Create a new appointment and auto-generate the assigned queue number.
     */
    public function createAppointment(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;
        $dateStr = Carbon::parse($data['appointment_date'])->toDateString();
        
        $latestAppointment = Appointment::where('hospital_id', $hospitalId)
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $dateStr)
            ->orderBy('queue_number', 'desc')
            ->first();

        $data['queue_number'] = $latestAppointment ? $latestAppointment->queue_number + 1 : 1;
        $data['status'] = $data['status'] ?? 'scheduled';

        return Appointment::create($data)->load(['patient', 'doctor']);
    }

    /**
     * Get a specific appointment ensuring they belong to the hospital.
     */
    public function getAppointmentById(int $id, int $hospitalId)
    {
        $appointment = Appointment::with(['patient', 'doctor', 'schedule'])->findOrFail($id);

        if ($appointment->hospital_id !== $hospitalId) {
            abort(403, 'Unauthorized access to appointment data');
        }

        return $appointment;
    }

    /**
     * Update an appointment.
     */
    public function updateAppointment(int $id, array $data, int $hospitalId)
    {
        $appointment = $this->getAppointmentById($id, $hospitalId);
        $appointment->update($data);

        return $appointment->load(['patient', 'doctor']);
    }

    /**
     * Delete an appointment.
     */
    public function deleteAppointment(int $id, int $hospitalId)
    {
        $appointment = $this->getAppointmentById($id, $hospitalId);
        return $appointment->delete();
    }

    /**
     * Call patient handler log.
     */
    public function callPatient(int $id, int $hospitalId)
    {
        $appointment = $this->getAppointmentById($id, $hospitalId);
        return 'Memanggil pasien ' . ($appointment->patient->name ?? 'Unknown') . ' di antrian ' . $appointment->queue_number;
    }
}
