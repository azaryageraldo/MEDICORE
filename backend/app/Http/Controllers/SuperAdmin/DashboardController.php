<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Hospital;
use App\Models\User;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function index()
    {
        $totalHospitals = Hospital::count();
        $totalUsers = User::count();
        $totalTransactions = Payment::count();

        // Let's get some recent hospitals just to flesh out the dashboard
        $recentHospitals = Hospital::orderBy('created_at', 'desc')->take(5)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_hospitals' => $totalHospitals,
                'total_users' => $totalUsers,
                'total_transactions' => $totalTransactions,
                'recent_hospitals' => $recentHospitals,
            ]
        ]);
    }
}
