<?php

namespace App\Services\SuperAdmin;

use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Hospital;
use Illuminate\Support\Facades\DB;

class SystemUsageService
{
    public function getOverallStatistics()
    {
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

        return [
            'summary' => [
                'total_patients' => Patient::count(),
                'total_doctors' => User::where('role', 'doctor')->count(),
                'total_appointments' => Appointment::count(),
                'total_hospitals' => Hospital::count(),
            ],
            'growth' => [
                'patients' => $patientGrowth,
                'appointments' => $appointmentGrowth,
            ]
        ];
    }

    public function getHospitalActivity()
    {
        return Hospital::withCount(['users as doctors_count' => function($query) {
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
    }
}
