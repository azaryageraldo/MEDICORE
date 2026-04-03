<?php

namespace App\Services\Nurse;

use App\Models\Appointment;
use App\Models\MedicalOrder;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Get dashboard metrics and data for a specific nurse based on their hospital.
     *
     * @param int $hospitalId
     * @return array
     */
    public function getDashboardData(int $hospitalId): array
    {
        // Appointments Today in the hospital
        $appointmentsToday = Appointment::with(['patient', 'doctor'])
            ->where('hospital_id', $hospitalId)
            ->whereDate('appointment_date', Carbon::today())
            ->orderBy('queue_number', 'asc')
            ->get();

        // Medical Orders (Tasks/Tugas) pending or in progress
        $activeTasks = MedicalOrder::with(['patient', 'doctor', 'items'])
            ->where('hospital_id', $hospitalId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Monthly Stats (Appointments per month for the last 6 months in the hospital)
        $monthlyStats = [];
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);
            $months[] = $date->format('M Y');
            $monthlyStats[] = Appointment::where('hospital_id', $hospitalId)
                ->whereMonth('appointment_date', $date->month)
                ->whereYear('appointment_date', $date->year)
                ->count();
        }

        // Completed appointments today
        $completedToday = $appointmentsToday->where('status', 'completed')->count();
        // Waiting patients today
        $waitingPatients = $appointmentsToday->where('status', 'pending')->count();

        return [
            'metrics' => [
                'total_appointments_today' => $appointmentsToday->count(),
                'waiting_patients' => $waitingPatients,
                'completed_today' => $completedToday,
                'active_tasks' => $activeTasks->count(),
            ],
            'appointments_today' => $appointmentsToday->take(10)->values(), // List of today's appointments
            'tasks' => $activeTasks->take(10)->values(), // List of active tasks
            'chart_data' => [
                'labels' => $months,
                'data' => $monthlyStats
            ]
        ];
    }
}
