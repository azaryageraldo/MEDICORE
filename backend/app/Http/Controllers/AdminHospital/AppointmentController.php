<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreAppointmentRequest;
use App\Http\Requests\AdminHospital\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\DoctorSchedule;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = Appointment::with(['patient', 'doctor', 'schedule'])->where('hospital_id', $hospitalId);

        // Search by patient name or doctor name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                })->orWhereHas('doctor', function ($q2) use ($search) {
                    $q2->where('name', 'like', '%' . $search . '%');
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }

        $appointments = $query->orderBy('appointment_date', 'asc')->paginate($request->per_page ?? 10);

        return response()->json($appointments);
    }

    public function store(StoreAppointmentRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $data = $request->validated();
        $data['hospital_id'] = $hospitalId;

        // Determine queue number
        // Queue logic: Daily per doctor (or per poly)
        $dateStr = Carbon::parse($data['appointment_date'])->toDateString();
        
        $latestAppointment = Appointment::where('hospital_id', $hospitalId)
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $dateStr)
            ->orderBy('queue_number', 'desc')
            ->first();

        $data['queue_number'] = $latestAppointment ? $latestAppointment->queue_number + 1 : 1;
        $data['status'] = $data['status'] ?? 'scheduled';

        $appointment = Appointment::create($data);

        return response()->json([
            'message' => 'Appointment berhasil dibuat',
            'data' => $appointment->load(['patient', 'doctor'])
        ], 201);
    }

    public function show($id)
    {
        $appointment = Appointment::with(['patient', 'doctor', 'schedule'])->findOrFail($id);

        if ($appointment->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($appointment);
    }

    public function update(UpdateAppointmentRequest $request, $id)
    {
        $appointment = Appointment::findOrFail($id);

        if ($appointment->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $appointment->update($request->validated());

        return response()->json([
            'message' => 'Appointment berhasil diperbarui',
            'data' => $appointment->load(['patient', 'doctor'])
        ]);
    }

    public function destroy($id)
    {
        $appointment = Appointment::findOrFail($id);

        if ($appointment->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $appointment->delete();

        return response()->json([
            'message' => 'Appointment berhasil dihapus'
        ]);
    }

    // Call Patient (Update status to in_progress or similar if needed)
    public function callPatient($id)
    {
        $appointment = Appointment::findOrFail($id);

        if ($appointment->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // We can just return success or update a specific field if we had a "calling" state.
        // For now, let's say calling means it's confirmed or just an action.
        return response()->json([
            'message' => 'Memanggil pasien ' . ($appointment->patient->name ?? 'Unknown') . ' di antrian ' . $appointment->queue_number
        ]);
    }
}
