<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Services\Cashier\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Display a listing of invoices.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $invoices = $this->invoiceService->getInvoices($request);
            return response()->json([
                'status' => 'success',
                'data' => $invoices
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data invoice',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show details for a specific invoice.
     */
    public function show($id): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->getInvoiceDetails($id);
            return response()->json([
                'status' => 'success',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invoice tidak ditemukan',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
