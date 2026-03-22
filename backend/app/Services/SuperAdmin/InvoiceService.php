<?php

namespace App\Services\SuperAdmin;

use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    /**
     * Get all invoices with their hospital names.
     */
    public function getAllInvoices()
    {
        return Invoice::with('hospital:id,name')->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new unpaid invoice.
     */
    public function createInvoice(array $data)
    {
        return Invoice::create(array_merge($data, [
            'status' => 'unpaid',
        ]));
    }

    /**
     * Update invoice status and handle proof upload.
     */
    public function updateInvoiceStatus(Invoice $invoice, array $data, $proofFile = null)
    {
        if ($proofFile) {
            if ($invoice->proof_path) {
                Storage::disk('public')->delete($invoice->proof_path);
            }
            $data['proof_path'] = $proofFile->store('invoices', 'public');
        }

        if ($data['status'] === 'paid' && $invoice->status !== 'paid') {
            $data['verified_at'] = now();
        } elseif ($data['status'] !== 'paid') {
            $data['verified_at'] = null;
        }

        if (array_key_exists('proof', $data)) {
            unset($data['proof']);
        }

        $invoice->update($data);

        return $invoice;
    }
}
