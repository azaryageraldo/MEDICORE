<?php

namespace App\Services\AdminHospital;

use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DoctorScheduleService
{
    /**
     * Get paginated schedules with filters.
     */
    public function getSchedules(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = DoctorSchedule::with('doctor')
            ->where('hospital_id', $hospitalId);

        if (!empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        if (!empty($filters['day'])) {
            $query->where('day', $filters['day']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active'] === 'true' || $filters['is_active'] === '1');
        }

        return $query->orderBy('day')->orderBy('start_time')->paginate($perPage);
    }

    /**
     * Create a new schedule.
     */
    public function createSchedule(array $data, int $hospitalId)
    {
        $data['hospital_id'] = $hospitalId;

        $doctor = User::where('id', $data['doctor_id'])
            ->where('hospital_id', $hospitalId)
            ->where('role', 'doctor')
            ->first();

        if (!$doctor) {
            throw ValidationException::withMessages(['doctor_id' => 'Dokter tidak ditemukan di rumah sakit ini.']);
        }

        $overlap = DoctorSchedule::where('doctor_id', $data['doctor_id'])
            ->where('day', $data['day'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function ($sq) use ($data) {
                      $sq->where('start_time', '<=', $data['start_time'])
                         ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();
            
        if ($overlap) {
            throw ValidationException::withMessages(['start_time' => 'Jadwal bentrok dengan jadwal yang sudah ada.']);
        }

        return DoctorSchedule::create($data);
    }

    /**
     * Get a specific schedule checking hospital authorization.
     */
    public function getScheduleById(int $id, int $hospitalId)
    {
        $schedule = DoctorSchedule::with('doctor')->findOrFail($id);

        if ($schedule->hospital_id !== $hospitalId) {
            abort(403, 'Unauthorized access to schedule data');
        }

        return $schedule;
    }

    /**
     * Update an existing schedule.
     */
    public function updateSchedule(int $id, array $data, int $hospitalId)
    {
        $schedule = $this->getScheduleById($id, $hospitalId);
        
        $overlap = DoctorSchedule::where('doctor_id', $schedule->doctor_id)
            ->where('id', '!=', $schedule->id)
            ->where('day', $data['day'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function ($sq) use ($data) {
                      $sq->where('start_time', '<=', $data['start_time'])
                         ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();
            
        if ($overlap) {
            throw ValidationException::withMessages(['start_time' => 'Jadwal bentrok dengan jadwal yang sudah ada.']);
        }

        $schedule->update($data);

        return $schedule;
    }

    /**
     * Delete a schedule.
     */
    public function deleteSchedule(int $id, int $hospitalId)
    {
        $schedule = $this->getScheduleById($id, $hospitalId);
        return $schedule->delete();
    }
}
