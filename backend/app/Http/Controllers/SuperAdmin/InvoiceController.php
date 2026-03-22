<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\SuperAdmin\InvoiceService;
use App\Http\Requests\SuperAdmin\StoreInvoiceRequest;
use App\Http\Requests\SuperAdmin\UpdateInvoiceStatusRequest;

class InvoiceController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    public function index()
    {
        return response()->json([
            'data' => $this->invoiceService->getAllInvoices()
        ]);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $invoice = $this->invoiceService->createInvoice($request->validated());

        return response()->json([
            'message' => 'Invoice berhasil dibuat.',
            'data' => $invoice
        ], 201);
    }

    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice)
    {
        $proofFile = $request->hasFile('proof') ? $request->file('proof') : null;
        $updatedInvoice = $this->invoiceService->updateInvoiceStatus($invoice, $request->validated(), $proofFile);

        return response()->json([
            'message' => 'Status invoice berhasil diperbarui.',
            'data' => $updatedInvoice
        ]);
    }
}
