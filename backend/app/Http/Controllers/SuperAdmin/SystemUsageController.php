<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Hospital;
use App\Http\Requests\SuperAdmin\SystemUsageRequest;
use Illuminate\Support\Facades\DB;

class SystemUsageController extends Controller
{
    /**
     * Get overall system usage statistics.
     */
    public function getStatistics(SystemUsageRequest $request)
    {
        $totalPatients = Patient::count();
        $totalDoctors = User::where('role', 'doctor')->count();
        $totalAppointments = Appointment::count();
        $totalHospitals = Hospital::count();

        // Growth data (last 6 months)
        $patientGrowth = Patient::select(DB::raw('COUNT(*) as count'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"))
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $appointmentGrowth = Appointment::select(DB::raw('COUNT(*) as count'), DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"))
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => [
                    'total_patients' => $totalPatients,
                    'total_doctors' => $totalDoctors,
                    'total_appointments' => $totalAppointments,
                    'total_hospitals' => $totalHospitals,
                ],
                'growth' => [
                    'patients' => $patientGrowth,
                    'appointments' => $appointmentGrowth,
                ]
            ]
        ]);
    }

    /**
     * Get activity per hospital.
     */
    public function getHospitalActivity(SystemUsageRequest $request)
    {
        $hospitals = Hospital::withCount(['users as doctors_count' => function($query) {
            $query->where('role', 'doctor');
        }])
        ->withCount('users as total_users_count')
        ->get()
        ->map(function($hospital) {
            return [
                'id' => $hospital->id,
                'name' => $hospital->name,
                'doctors_count' => $hospital->doctors_count,
                'patients_count' => Patient::where('hospital_id', $hospital->id)->count(),
                'appointments_count' => Appointment::where('hospital_id', $hospital->id)->count(),
                'status' => $hospital->status,
                'last_activity' => Appointment::where('hospital_id', $hospital->id)->latest()->first()?->created_at,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $hospitals
        ]);
    }
}
