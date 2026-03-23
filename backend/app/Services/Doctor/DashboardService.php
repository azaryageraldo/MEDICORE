<?php

namespace App\Services\Doctor;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Get dashboard metrics and data for a specific doctor.
     *
     * @param int $doctorId
     * @return array
     */
    public function getDashboardData(int $doctorId): array
    {
        // Appointments Today
        $appointmentsToday = Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', Carbon::today())
            ->orderBy('id', 'asc') // or queue_number
            ->get();

        // Total Patients Handled (Unique count across appointments)
        $totalPatientsHandled = Appointment::where('doctor_id', $doctorId)
            ->distinct('patient_id')
            ->count();

        // Monthly Stats (Appointments per month for the last 6 months)
        $monthlyStats = [];
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $months[] = $date->format('M Y');
            $monthlyStats[] = Appointment::where('doctor_id', $doctorId)
                ->whereMonth('appointment_date', $date->month)
                ->whereYear('appointment_date', $date->year)
                ->count();
        }

        // Recent Medical Records this week (approx. based on completed appointments)
        $completedThisWeek = Appointment::where('doctor_id', $doctorId)
            ->where('status', 'completed')
            ->whereBetween('appointment_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->count();

        return [
            'metrics' => [
                'total_appointments_today' => $appointmentsToday->count(),
                'total_patients' => $totalPatientsHandled,
                'waiting_patients' => $appointmentsToday->where('status', 'pending')->count(),
                'completed_this_week' => $completedThisWeek,
            ],
            'appointments_today' => $appointmentsToday->take(5), // Latest 5 upcoming for dashboard
            'chart_data' => [
                'labels' => $months,
                'data' => $monthlyStats
            ]
        ];
    }
}
