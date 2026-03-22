<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreDoctorScheduleRequest;
use App\Http\Requests\AdminHospital\UpdateDoctorScheduleRequest;
use App\Services\AdminHospital\DoctorScheduleService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DoctorScheduleController extends Controller
{
    protected $doctorScheduleService;

    public function __construct(DoctorScheduleService $doctorScheduleService)
    {
        $this->doctorScheduleService = $doctorScheduleService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $schedules = $this->doctorScheduleService->getSchedules($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($schedules);
    }

    public function store(StoreDoctorScheduleRequest $request)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $schedule = $this->doctorScheduleService->createSchedule($request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Jadwal dokter berhasil ditambahkan.',
                'data' => $schedule
            ], 201);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 422);
        }
    }

    public function show($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $schedule = $this->doctorScheduleService->getScheduleById($id, $hospitalId);

        return response()->json($schedule);
    }

    public function update(UpdateDoctorScheduleRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $schedule = $this->doctorScheduleService->updateSchedule($id, $request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Jadwal dokter berhasil diperbarui.',
                'data' => $schedule
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 422);
        }
    }

    public function destroy($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $this->doctorScheduleService->deleteSchedule($id, $hospitalId);

        return response()->json([
            'message' => 'Jadwal dokter berhasil dihapus.'
        ]);
    }
}
