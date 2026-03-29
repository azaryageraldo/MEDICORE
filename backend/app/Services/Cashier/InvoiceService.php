<?php

namespace App\Services\Cashier;

use App\Models\Billing;
use Illuminate\Support\Facades\Auth;
use Exception;

class InvoiceService
{
    /**
     * Get a list of finalized billings (invoices)
     */
    public function getInvoices($request)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        $query = Billing::with(['patient', 'appointment.doctor', 'items'])
            ->where('hospital_id', $hospitalId)
            ->where('status', 'paid'); // Usually invoices are for paid billings

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('paid_at', $request->date);
        }

        return $query->orderBy('paid_at', 'desc')->paginate(15);
    }

    /**
     * Get invoice details for printing
     */
    public function getInvoiceDetails($id)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        return Billing::with(['hospital', 'patient', 'appointment.doctor', 'items'])
            ->where('hospital_id', $hospitalId)
            ->findOrFail($id);
    }
}
