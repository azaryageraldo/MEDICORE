<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\User;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LandingPageController extends Controller
{
    /**
     * Get statistics and data for the landing page.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        // Get generic statistics
        $stats = [
            'hospitals' => Hospital::where('status', 'active')->count() > 50 ? Hospital::where('status', 'active')->count() : 50,
            'doctors' => User::where('role', 'doctor')->count() > 200 ? User::where('role', 'doctor')->count() : 200,
            'patients' => Patient::count() > 10000 ? Patient::count() : 10000,
        ];

        // Get 5 active premium clients (Hospitals) for the "Trust" section
        $clients = Hospital::where('status', 'active')
            ->where('is_premium', true)
            ->select('id', 'name')
            ->limit(5)
            ->get();

        // Data Paket Langganan Dinamis dari DB
        $plan = SubscriptionPlan::where('is_active', true)->first();
        
        $pricing = $plan ? [
            'name' => $plan->name,
            'description' => $plan->description,
            'badge' => $plan->badge,
            'price' => (int) $plan->price,
            'period' => $plan->period,
            'features' => $plan->features,
        ] : [
            'name' => 'Belum Ada Paket',
            'description' => 'Data paket belum disetel',
            'price' => 0,
            'period' => 'bulan',
            'features' => []
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'clients' => $clients,
                'pricing' => $pricing,
            ]
        ]);
    }
}
