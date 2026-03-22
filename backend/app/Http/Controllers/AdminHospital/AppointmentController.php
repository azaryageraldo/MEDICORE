<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreAppointmentRequest;
use App\Http\Requests\AdminHospital\UpdateAppointmentRequest;
use App\Services\AdminHospital\AppointmentService;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    protected $appointmentService;

    public function __construct(AppointmentService $appointmentService)
    {
        $this->appointmentService = $appointmentService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $appointments = $this->appointmentService->getAppointments($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($appointments);
    }

    public function store(StoreAppointmentRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $appointment = $this->appointmentService->createAppointment($request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Appointment berhasil dibuat',
            'data' => $appointment
        ], 201);
    }

    public function show($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $appointment = $this->appointmentService->getAppointmentById($id, $hospitalId);

        return response()->json($appointment);
    }

    public function update(UpdateAppointmentRequest $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $appointment = $this->appointmentService->updateAppointment($id, $request->validated(), $hospitalId);

        return response()->json([
            'message' => 'Appointment berhasil diperbarui',
            'data' => $appointment
        ]);
    }

    public function destroy($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $this->appointmentService->deleteAppointment($id, $hospitalId);

        return response()->json([
            'message' => 'Appointment berhasil dihapus'
        ]);
    }

    public function callPatient($id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $message = $this->appointmentService->callPatient($id, $hospitalId);

        return response()->json([
            'message' => $message
        ]);
    }
}
