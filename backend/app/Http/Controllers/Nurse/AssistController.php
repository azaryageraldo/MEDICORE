<?php

namespace App\Http\Controllers\Nurse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nurse\AssistRequest;
use App\Services\Nurse\AssistService;
use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Models\User;

class AssistController extends Controller
{
    protected $assistService;

    public function __construct(AssistService $assistService)
    {
        $this->assistService = $assistService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        $appointments = $this->assistService->getAssistAppointments($hospitalId, $request->all(), $request->per_page ?? 10);

        // Fetch doctors for filter
        $doctors = User::where('hospital_id', $hospitalId)->where('role', 'doctor')->select('id', 'name')->get();

        ActivityLog::create([
            'user_id' => $userId,
            'hospital_id' => $hospitalId,
            'action' => 'viewed',
            'model' => 'Appointment',
            'description' => "Perawat melihat daftar assist dokter",
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'appointments' => $appointments,
            'doctors' => $doctors
        ]);
    }

    public function submit(AssistRequest $request, $id)
    {
        $hospitalId = auth()->user()->hospital_id;
        $userId = auth()->id();
        
        $appointment = $this->assistService->submitAssist($id, $request->validated(), $hospitalId, $userId);

        return response()->json([
            'message' => 'Status dan tindakan awal berhasil diperbarui',
            'data' => $appointment
        ]);
    }
}
