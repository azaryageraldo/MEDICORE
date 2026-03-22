<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreBillingRequest;
use App\Http\Requests\AdminHospital\UpdateBillingRequest;
use App\Services\AdminHospital\BillingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    protected $billingService;

    public function __construct(BillingService $billingService)
    {
        $this->billingService = $billingService;
    }

    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $billings = $this->billingService->getBillings($hospitalId, $request->all(), $request->per_page ?? 10);

        return response()->json($billings);
    }

    public function store(StoreBillingRequest $request)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $billing = $this->billingService->createBilling($request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Tagihan berhasil dibuat',
                'data' => $billing
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal membuat tagihan', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $billing = $this->billingService->getBillingById($id, $hospitalId);
            return response()->json($billing);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }

    public function update(UpdateBillingRequest $request, $id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $billing = $this->billingService->updateBilling($id, $request->validated(), $hospitalId);

            return response()->json([
                'message' => 'Status/Data tagihan berhasil diperbarui',
                'data' => $billing
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal memperbarui tagihan', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $hospitalId = auth()->user()->hospital_id;
            $this->billingService->deleteBilling($id, $hospitalId);

            return response()->json([
                'message' => 'Tagihan berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->first()[0]], 403);
        }
    }
}
