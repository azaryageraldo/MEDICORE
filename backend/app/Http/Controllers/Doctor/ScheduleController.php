<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\ScheduleService;
use App\Http\Requests\Doctor\GetAppointmentsRequest;
use App\Http\Requests\Doctor\UpdateAppointmentStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    protected $scheduleService;

    public function __construct(ScheduleService $scheduleService)
    {
        $this->scheduleService = $scheduleService;
    }

    /**
     * Display the doctor's weekly practice schedule.
     */
    public function getSchedule(Request $request)
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;

        $schedules = $this->scheduleService->getMySchedule($doctorId, $hospitalId);

        return response()->json($schedules);
    }

    /**
     * Display a paginated list of the doctor's appointments.
     */
    public function getAppointments(GetAppointmentsRequest $request)
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;

        $appointments = $this->scheduleService->getMyAppointments($doctorId, $hospitalId, $request->validated(), $request->per_page ?? 10);

        return response()->json($appointments);
    }

    /**
     * Update the status of an appointment (e.g., mark as completed).
     */
    public function updateAppointmentStatus(UpdateAppointmentStatusRequest $request, $id)
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;

            $appointment = $this->scheduleService->updateAppointmentStatus($id, $request->status, $doctorId, $hospitalId);

            return response()->json([
                'message' => 'Status antrian berhasil diperbarui.',
                'data' => $appointment
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal memperbarui status antrian.', 'error' => $e->getMessage()], 500);
        }
    }
}
