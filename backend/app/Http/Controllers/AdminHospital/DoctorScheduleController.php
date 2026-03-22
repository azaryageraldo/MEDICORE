<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreDoctorScheduleRequest;
use App\Http\Requests\AdminHospital\UpdateDoctorScheduleRequest;
use App\Models\DoctorSchedule;
use Illuminate\Http\Request;

class DoctorScheduleController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = DoctorSchedule::with('doctor')
            ->where('hospital_id', $hospitalId);

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('day')) {
            $query->where('day', $request->day);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === 'true' || $request->is_active === '1');
        }

        $schedules = $query->orderBy('day')->orderBy('start_time')->paginate($request->per_page ?? 10);

        return response()->json($schedules);
    }

    public function store(StoreDoctorScheduleRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        
        // Validation handled by Form Request
        $data = $request->validated();
        $data['hospital_id'] = $hospitalId;

        // Check if doctor belongs to this hospital
        $doctor = \App\Models\User::where('id', $data['doctor_id'])
            ->where('hospital_id', $hospitalId)
            ->where('role', 'doctor')
            ->first();

        if (!$doctor) {
            return response()->json(['message' => 'Dokter tidak ditemukan di rumah sakit ini.'], 404);
        }

        // Validate time overlap for the same doctor and day
        $overlap = DoctorSchedule::where('doctor_id', $data['doctor_id'])
            ->where('day', $data['day'])
            ->where(function($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function($sq) use ($data) {
                      $sq->where('start_time', '<=', $data['start_time'])
                         ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();
            
        if ($overlap) {
            return response()->json(['message' => 'Jadwal bentrok dengan jadwal yang sudah ada.'], 422);
        }

        $schedule = DoctorSchedule::create($data);

        return response()->json([
            'message' => 'Jadwal dokter berhasil ditambahkan.',
            'data' => $schedule
        ], 201);
    }

    public function show(DoctorSchedule $doctor_schedule)
    {
        if ($doctor_schedule->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $doctor_schedule->load('doctor');
        return response()->json($doctor_schedule);
    }

    public function update(UpdateDoctorScheduleRequest $request, DoctorSchedule $doctor_schedule)
    {
        if ($doctor_schedule->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validated();
        
        // Validate time overlap excluding current schedule
        $overlap = DoctorSchedule::where('doctor_id', $doctor_schedule->doctor_id)
            ->where('id', '!=', $doctor_schedule->id)
            ->where('day', $data['day'])
            ->where(function($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function($sq) use ($data) {
                      $sq->where('start_time', '<=', $data['start_time'])
                         ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();
            
        if ($overlap) {
            return response()->json(['message' => 'Jadwal bentrok dengan jadwal yang sudah ada.'], 422);
        }

        $doctor_schedule->update($data);

        return response()->json([
            'message' => 'Jadwal dokter berhasil diperbarui.',
            'data' => $doctor_schedule
        ]);
    }

    public function destroy(DoctorSchedule $doctor_schedule)
    {
        if ($doctor_schedule->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $doctor_schedule->delete();

        return response()->json([
            'message' => 'Jadwal dokter berhasil dihapus.'
        ]);
    }
}
