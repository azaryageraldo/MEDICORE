<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Services\Cashier\PaymentService;
use App\Http\Requests\Cashier\ProcessPaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function pending(Request $request): JsonResponse
    {
        try {
            $payments = $this->paymentService->getPendingPayments($request);
            return response()->json([
                'status' => 'success',
                'data' => $payments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data pembayaran tertunda',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function process(ProcessPaymentRequest $request, $id): JsonResponse
    {
        try {
            $payment = $this->paymentService->processPayment($id, $request->validated());
            return response()->json([
                'status' => 'success',
                'message' => 'Pembayaran berhasil diproses',
                'data' => $payment
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
    
    public function history(Request $request): JsonResponse
    {
        try {
            $history = $this->paymentService->getPaymentHistory($request);
            return response()->json([
                'status' => 'success',
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil riwayat pembayaran',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
