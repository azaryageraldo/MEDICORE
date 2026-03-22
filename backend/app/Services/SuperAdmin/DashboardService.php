<?php

namespace App\Services\SuperAdmin;

use App\Models\Hospital;
use App\Models\User;
use App\Models\Patient;
use App\Models\Contract;
use App\Models\ActivityLog;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Combine all metrics necessary for SuperAdmin Dashboard.
     */
    public function getDashboardMetrics(): array
    {
        return [
            'total_hospitals'        => Hospital::count(),
            'active_hospitals'       => Hospital::where('status', 'active')->count(),
            'inactive_hospitals'     => Hospital::whereIn('status', ['inactive', 'suspended'])->count(),
            'total_users'            => User::count(),
            'total_doctors'          => User::where('role', 'doctor')->count(),
            'total_patients'         => Patient::count(),
            'chart_months'           => $this->getLastSixMonthsLabels(),
            'chart_hospitals_monthly'=> $this->getHospitalsMonthlyOverLastSixMonths(),
            'chart_patients_monthly' => $this->getPatientsMonthlyOverLastSixMonths(),
            'expiring_contracts'     => $this->getExpiringContracts(30, 5),
            'recent_activities'      => $this->getRecentActivities(8),
            'recent_hospitals'       => $this->getRecentHospitals(5),
        ];
    }

    private function getLastSixMonthsLabels(): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[] = $date->translatedFormat('M Y');
        }
        return $months;
    }

    private function getHospitalsMonthlyOverLastSixMonths(): array
    {
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthlyData[] = Hospital::whereYear('created_at', $date->year)
                                     ->whereMonth('created_at', $date->month)
                                     ->count();
        }
        return $monthlyData;
    }

    private function getPatientsMonthlyOverLastSixMonths(): array
    {
        $patientMonthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $patientMonthlyData[] = Patient::whereYear('created_at', $date->year)
                                           ->whereMonth('created_at', $date->month)
                                           ->count();
        }
        return $patientMonthlyData;
    }

    private function getExpiringContracts(int $daysThreshold, int $limit)
    {
        return Contract::with('hospital')
            ->where('status', 'active')
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays($daysThreshold)])
            ->orderBy('end_date')
            ->take($limit)
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'hospital'     => $c->hospital->name ?? '-',
                'service_type' => $c->service_type,
                'end_date'     => $c->end_date->format('d M Y'),
                'days_left'    => Carbon::today()->diffInDays($c->end_date),
            ]);
    }

    private function getRecentActivities(int $limit)
    {
        return ActivityLog::with('user')
            ->orderByDesc('created_at')
            ->take($limit)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'user'        => $a->user->name ?? 'System',
                'action'      => $a->action,
                'description' => $a->description,
                'created_at'  => $a->created_at->diffForHumans(),
            ]);
    }

    private function getRecentHospitals(int $limit)
    {
        return Hospital::orderByDesc('created_at')
            ->take($limit)
            ->get(['id', 'name', 'domain', 'status', 'created_at']);
    }
}
