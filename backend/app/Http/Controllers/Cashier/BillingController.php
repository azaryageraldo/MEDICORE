<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Services\Cashier\BillingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BillingController extends Controller
{
    protected $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    /**
     * Display a listing of billings.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $billings = $this->billingService->getAllBillings($request);
            return response()->json([
                'status' => 'success',
                'data' => $billings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data tagihan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display pending appointments (unbilled).
     */
    public function unbilled(Request $request): JsonResponse
    {
        try {
            $appointments = $this->billingService->getUnbilledAppointments($request);
            return response()->json([
                'status' => 'success',
                'data' => $appointments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data janji temu yang belum ditagihkan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a new billing for an appointment.
     */
    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'appointment_id' => 'required|integer|exists:appointments,id'
        ]);

        try {
            $billing = $this->billingService->generateBilling($request->appointment_id);
            return response()->json([
                'status' => 'success',
                'message' => 'Tagihan berhasil dibuat',
                'data' => $billing
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified billing.
     */
    public function show($id): JsonResponse
    {
        try {
            $billing = $this->billingService->getBillingDetails($id);
            return response()->json([
                'status' => 'success',
                'data' => $billing
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan tidak ditemukan',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
