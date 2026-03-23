<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\Doctor\MedicalOrderService;
use App\Http\Requests\Doctor\StoreMedicalOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicalOrderController extends Controller
{
    protected MedicalOrderService $orderService;

    public function __construct(MedicalOrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Get a list of medical orders created by this doctor.
     */
    public function index(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;
        $filters = $request->only(['search', 'type']);
        $perPage = $request->input('per_page', 10);

        $orders = $this->orderService->getOrders($doctorId, $hospitalId, $filters, $perPage);

        return response()->json($orders);
    }

    /**
     * Search patients to create an order
     */
    public function searchPatients(Request $request): JsonResponse
    {
        $doctorId = auth()->id();
        $hospitalId = auth()->user()->hospital_id;
        $search = $request->input('q', '');

        $patients = $this->orderService->getRecentPatients($doctorId, $hospitalId, $search);

        return response()->json($patients);
    }

    /**
     * Store a new Medical Order
     */
    public function store(StoreMedicalOrderRequest $request): JsonResponse
    {
        try {
            $doctorId = auth()->id();
            $hospitalId = auth()->user()->hospital_id;
            $ipAddress = $request->ip();

            $data = $request->validated();

            $order = $this->orderService->createOrder($data, $doctorId, $hospitalId, $ipAddress);

            return response()->json([
                'message' => 'Order penunjang berhasil dibuat dan diteruskan.',
                'data' => $order
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal membuat order penunjang.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
