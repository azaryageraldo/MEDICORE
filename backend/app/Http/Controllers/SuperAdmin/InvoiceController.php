<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Http\Requests\SuperAdmin\StoreInvoiceRequest;
use App\Http\Requests\SuperAdmin\UpdateInvoiceStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with('hospital:id,name')->orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $invoices]);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $invoice = Invoice::create(array_merge($request->validated(), [
            'status' => 'unpaid',
        ]));

        return response()->json([
            'message' => 'Invoice berhasil dibuat.',
            'data' => $invoice
        ], 201);
    }

    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice)
    {
        $data = $request->validated();
        
        if ($request->hasFile('proof')) {
            if ($invoice->proof_path) {
                Storage::disk('public')->delete($invoice->proof_path);
            }
            $data['proof_path'] = $request->file('proof')->store('invoices', 'public');
        }

        if ($data['status'] === 'paid' && $invoice->status !== 'paid') {
            $data['verified_at'] = now();
        } elseif ($data['status'] !== 'paid') {
            $data['verified_at'] = null;
        }

        // Remove 'proof' file from data before update, it's already stored in 'proof_path'
        unset($data['proof']);

        $invoice->update($data);

        return response()->json([
            'message' => 'Status invoice berhasil diperbarui.',
            'data' => $invoice
        ]);
    }
}
