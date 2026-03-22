<?php

namespace App\Services\AdminHospital;

use App\Models\Billing;
use App\Models\BillingItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Get paginated billings with filters.
     */
    public function getBillings(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = Billing::with(['patient', 'appointment', 'items'])
            ->where('hospital_id', $hospitalId);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new billing with its items inside a transaction.
     */
    public function createBilling(array $data, int $hospitalId)
    {
        DB::beginTransaction();
        try {
            $totalAmount = array_sum(array_column($data['items'], 'amount'));
            
            $billing = Billing::create([
                'hospital_id'    => $hospitalId,
                'patient_id'     => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'total_amount'   => $totalAmount,
                'status'         => $data['status'],
                'payment_method' => $data['payment_method'] ?? null,
                'paid_at'        => $data['status'] === 'paid' ? now() : null,
            ]);

            foreach ($data['items'] as $item) {
                BillingItem::create([
                    'billing_id'  => $billing->id,
                    'description' => $item['description'],
                    'amount'      => $item['amount']
                ]);
            }

            DB::commit();

            return $billing->load('items', 'patient');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get a specific billing checking hospital authorization.
     */
    public function getBillingById(int $id, int $hospitalId)
    {
        $billing = Billing::with(['patient', 'appointment', 'items'])->findOrFail($id);

        if ($billing->hospital_id !== $hospitalId) {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to billing data']);
        }

        return $billing;
    }

    /**
     * Update a billing and its items inside a transaction.
     */
    public function updateBilling(int $id, array $data, int $hospitalId)
    {
        $billing = $this->getBillingById($id, $hospitalId);

        DB::beginTransaction();
        try {
            if (isset($data['items'])) {
                $billing->items()->delete();

                $totalAmount = 0;
                foreach ($data['items'] as $item) {
                    BillingItem::create([
                        'billing_id'  => $billing->id,
                        'description' => $item['description'],
                        'amount'      => $item['amount']
                    ]);
                    $totalAmount += $item['amount'];
                }
                $billing->total_amount = $totalAmount;
            }

            if (isset($data['status'])) {
                $billing->status = $data['status'];
                if ($data['status'] === 'paid' && !$billing->paid_at) {
                    $billing->paid_at = now();
                } elseif ($data['status'] === 'unpaid' || $data['status'] === 'refunded') {
                    $billing->paid_at = null;
                }
            }
            
            if (isset($data['payment_method'])) {
                $billing->payment_method = $data['payment_method'];
            }

            $billing->save();

            DB::commit();

            return $billing->fresh(['items', 'patient']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a billing.
     */
    public function deleteBilling(int $id, int $hospitalId)
    {
        $billing = $this->getBillingById($id, $hospitalId);
        return $billing->delete();
    }
}
