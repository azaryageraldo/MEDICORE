<?php

namespace App\Services\Doctor;

use App\Models\Appointment;
use App\Models\ActivityLog;
use Illuminate\Pagination\LengthAwarePaginator;

class ConsultationHistoryService
{
    /**
     * Get paginated history of consultations (completed appointments) for this doctor
     */
    public function getHistory(int $doctorId, int $hospitalId, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Appointment::with(['patient', 'medicalRecord.prescription', 'medicalRecord.attachments'])
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->where('status', 'completed'); // Consultations are completed appointments

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }
        
        if (!empty($filters['date'])) {
            $query->whereDate('appointment_date', $filters['date']);
        }

        return $query->orderBy('appointment_date', 'desc')->paginate($perPage);
    }

    /**
     * Get specific consultation details
     */
    public function getConsultationDetails(int $appointmentId, int $doctorId, int $hospitalId, string $ipAddress): Appointment
    {
        $appointment = Appointment::with(['patient', 'medicalRecord.prescription.items.medicine', 'medicalRecord.attachments'])
            ->where('id', $appointmentId)
            ->where('doctor_id', $doctorId)
            ->where('hospital_id', $hospitalId)
            ->firstOrFail();

        // Log Activity
        ActivityLog::create([
            'user_id' => $doctorId,
            'hospital_id' => $hospitalId,
            'action' => 'VIEW_CONSULTATION_HISTORY',
            'model' => 'Appointment',
            'model_id' => $appointment->id,
            'description' => "Dokter melihat riwayat konsultasi pasien {$appointment->patient->name}",
            'ip_address' => $ipAddress,
        ]);

        return $appointment;
    }
}
