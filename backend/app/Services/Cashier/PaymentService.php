<?php

namespace App\Services\Cashier;

use App\Models\Billing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class PaymentService
{
    public function getPendingPayments($request)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        $query = Billing::with(['patient', 'appointment.doctor'])
            ->where('hospital_id', $hospitalId)
            ->whereIn('status', ['unpaid', 'partial', 'pending']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    public function processPayment($billingId, $data)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        $billing = Billing::where('hospital_id', $hospitalId)
            ->findOrFail($billingId);

        if ($billing->status === 'paid') {
            throw new Exception('Tagihan ini sudah lunas.');
        }

        if ($data['amount_paid'] < $billing->total_amount) {
            throw new Exception('Jumlah pembayaran kurang dari total tagihan.');
        }

        DB::beginTransaction();
        try {
            $billing->update([
                'status' => 'paid',
                'payment_method' => $data['payment_method'],
                'paid_at' => now(),
            ]);
            
            DB::commit();
            return $billing;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    public function getPaymentHistory($request)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        $query = Billing::with(['patient', 'appointment.doctor'])
            ->where('hospital_id', $hospitalId)
            ->where('status', 'paid');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        return $query->orderBy('paid_at', 'desc')->paginate(15);
    }
}
