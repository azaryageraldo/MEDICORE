<?php

namespace App\Services\Cashier;

use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class BillingService
{
    public function getAllBillings($request)
    {
        $hospitalId = Auth::user()->hospital_id;
        
        $query = Billing::with(['patient', 'appointment.doctor'])
            ->where('hospital_id', $hospitalId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    public function getUnbilledAppointments($request)
    {
        $hospitalId = Auth::user()->hospital_id;

        // Cari appointment yang sudah selesai (memiliki rekam medis) tapi belum punya billing
        $query = Appointment::with(['patient', 'doctor', 'medicalRecord.prescription.items.medicine'])
            ->where('hospital_id', $hospitalId)
            ->where('status', 'completed')
            ->whereDoesntHave('billing'); // Asumsikan kita butuh relation `billing` di Appointment Model, kita cek nanti

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('appointment_date', 'desc')->paginate(15);
    }

    public function generateBilling($appointmentId)
    {
        $hospitalId = Auth::user()->hospital_id;

        $appointment = Appointment::with(['medicalRecord.prescription.items.medicine', 'patient'])
            ->where('hospital_id', $hospitalId)
            ->findOrFail($appointmentId);

        // Pastikan belum ada billing
        $existingBilling = Billing::where('appointment_id', $appointment->id)->first();
        if ($existingBilling) {
            throw new Exception('Tagihan untuk kunjungan ini sudah ada.');
        }

        DB::beginTransaction();
        try {
            // Kita hitung totalnya
            // Asumsi biaya konsultasi dasar: 150.000
            $consultationFee = 150000;
            $totalAmount = $consultationFee;

            $billingItems = [];
            
            // 1. Biaya Konsultasi
            $billingItems[] = [
                'description' => 'Biaya Konsultasi Dokter',
                'amount' => $consultationFee
            ];

            // 2. Biaya Obat (dari EMR / Prescription)
            if ($appointment->medicalRecord && $appointment->medicalRecord->prescription) {
                foreach ($appointment->medicalRecord->prescription->items as $item) {
                    $medicinePrice = $item->medicine->price ?? 0;
                    $itemTotal = $medicinePrice * $item->quantity;
                    
                    if ($itemTotal > 0) {
                        $billingItems[] = [
                            'description' => 'Obat: ' . $item->medicine->name . ' (' . $item->quantity . ' ' . ($item->medicine->unit ?? 'pcs') . ')',
                            'amount' => $itemTotal
                        ];
                        $totalAmount += $itemTotal;
                    }
                }
            }

            // Buat Billing
            $billing = Billing::create([
                'hospital_id' => $hospitalId,
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id,
                'total_amount' => $totalAmount,
                'status' => 'unpaid',
            ]);

            // Insert Billing Items
            foreach ($billingItems as $item) {
                BillingItem::create([
                    'billing_id' => $billing->id,
                    'description' => $item['description'],
                    'amount' => $item['amount']
                ]);
            }

            DB::commit();

            return $billing->load('items');

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getBillingDetails($id)
    {
        $hospitalId = Auth::user()->hospital_id;
        return Billing::with(['items', 'patient', 'appointment.doctor'])
            ->where('hospital_id', $hospitalId)
            ->findOrFail($id);
    }
}
