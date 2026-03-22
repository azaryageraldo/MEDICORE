<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreBillingRequest;
use App\Http\Requests\AdminHospital\UpdateBillingRequest;
use App\Models\Billing;
use App\Models\BillingItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = Billing::with(['patient', 'appointment', 'items'])
            ->where('hospital_id', $hospitalId);

        // Search by patient name or Medical Record Number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $billings = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($billings);
    }

    public function store(StoreBillingRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $data = $request->validated();
        
        DB::beginTransaction();
        try {
            $totalAmount = array_sum(array_column($data['items'], 'amount'));
            
            $billing = Billing::create([
                'hospital_id' => $hospitalId,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'total_amount' => $totalAmount,
                'status' => $data['status'],
                'payment_method' => $data['payment_method'] ?? null,
                'paid_at' => $data['status'] === 'paid' ? now() : null,
            ]);

            foreach ($data['items'] as $item) {
                BillingItem::create([
                    'billing_id' => $billing->id,
                    'description' => $item['description'],
                    'amount' => $item['amount']
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Tagihan berhasil dibuat',
                'data' => $billing->load('items', 'patient')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal membuat tagihan', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $billing = Billing::with(['patient', 'appointment', 'items'])->findOrFail($id);

        if ($billing->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($billing);
    }

    public function update(UpdateBillingRequest $request, $id)
    {
        $billing = Billing::findOrFail($id);

        if ($billing->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validated();
        
        DB::beginTransaction();
        try {
            if (isset($data['items'])) {
                // Delete old items
                $billing->items()->delete();

                // Re-add items
                $totalAmount = 0;
                foreach ($data['items'] as $item) {
                    BillingItem::create([
                        'billing_id' => $billing->id,
                        'description' => $item['description'],
                        'amount' => $item['amount']
                    ]);
                    $totalAmount += $item['amount'];
                }
                $billing->total_amount = $totalAmount;
            }

            if (isset($data['status'])) {
                $billing->status = $data['status'];
                // Update paid_at if status becomes paid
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

            return response()->json([
                'message' => 'Status/Data tagihan berhasil diperbarui',
                'data' => $billing->fresh(['items', 'patient'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal memperbarui tagihan', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $billing = Billing::findOrFail($id);

        if ($billing->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $billing->delete();

        return response()->json([
            'message' => 'Tagihan berhasil dihapus'
        ]);
    }
}
