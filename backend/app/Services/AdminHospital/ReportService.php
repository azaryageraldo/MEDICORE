<?php

namespace App\Services\AdminHospital;

use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Medicine;
use Carbon\Carbon;

class ReportService
{
    /**
     * Generate comprehensive reports based on requested type.
     */
    public function generateReport(int $hospitalId, string $type, ?string $startDate, ?string $endDate)
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : null;

        $response = [
            'type'    => $type,
            'title'   => '',
            'columns' => [],
            'data'    => [],
            'summary' => []
        ];

        switch ($type) {
            case 'pasien':
                $response['title'] = 'Laporan Data Pasien';
                $response['columns'] = [
                    ['key' => 'medical_record_number', 'label' => 'No. RM'],
                    ['key' => 'name', 'label' => 'Nama Pasien'],
                    ['key' => 'nik', 'label' => 'NIK'],
                    ['key' => 'gender', 'label' => 'Jenis Kelamin'],
                    ['key' => 'phone', 'label' => 'No. HP'],
                    ['key' => 'created_at_formatted', 'label' => 'Tanggal Terdaftar']
                ];
                
                $query = Patient::where('hospital_id', $hospitalId);
                if ($start) $query->where('created_at', '>=', $start);
                if ($end) $query->where('created_at', '<=', $end);
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->created_at_formatted = $item->created_at->format('d/m/Y H:i');
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Pasien Terdaftar', 'value' => $data->count()]
                ];
                break;

            case 'dokter':
                $response['title'] = 'Laporan Data Dokter';
                $response['columns'] = [
                    ['key' => 'name', 'label' => 'Nama Dokter'],
                    ['key' => 'email', 'label' => 'Email'],
                    ['key' => 'phone', 'label' => 'No. HP'],
                    ['key' => 'specialization', 'label' => 'Spesialisasi']
                ];
                
                $query = User::where('hospital_id', $hospitalId)->where('role', 'doctor');
                if ($start) $query->where('created_at', '>=', $start);
                if ($end) $query->where('created_at', '<=', $end);
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->specialization = 'Umum'; 
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Dokter Aktif', 'value' => $data->count()]
                ];
                break;

            case 'kunjungan':
                $response['title'] = 'Laporan Kunjungan & Antrian';
                $response['columns'] = [
                    ['key' => 'queue_number', 'label' => 'No. Antrian'],
                    ['key' => 'appointment_date_formatted', 'label' => 'Tanggal Konsultasi'],
                    ['key' => 'patient.name', 'label' => 'Nama Pasien'],
                    ['key' => 'doctor.name', 'label' => 'Dokter Pemeriksa'],
                    ['key' => 'status', 'label' => 'Status']
                ];
                
                $query = Appointment::with(['patient', 'doctor'])->where('hospital_id', $hospitalId);
                if ($start) $query->where('appointment_date', '>=', $start);
                if ($end) $query->where('appointment_date', '<=', $end);
                
                $data = $query->latest('appointment_date')->get()->map(function($item) {
                    $item->appointment_date_formatted = Carbon::parse($item->appointment_date)->format('d/m/Y');
                    $item['patient.name'] = $item->patient->name ?? '-';
                    $item['doctor.name'] = $item->doctor->name ?? '-';
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Kunjungan', 'value' => $data->count()],
                    ['label' => 'Selesai', 'value' => $data->where('status', 'completed')->count()],
                    ['label' => 'Dibatalkan', 'value' => $data->where('status', 'cancelled')->count()]
                ];
                break;

            case 'keuangan':
                $response['title'] = 'Laporan Keuangan & Billing';
                $response['columns'] = [
                    ['key' => 'invoice_id', 'label' => 'No. Invoice'],
                    ['key' => 'created_at_formatted', 'label' => 'Tanggal Tagihan'],
                    ['key' => 'patient.name', 'label' => 'Nama Pasien'],
                    ['key' => 'payment_method', 'label' => 'Metode Bayar'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'total_amount_formatted', 'label' => 'Total Pembayaran (Rp)']
                ];
                
                $query = Billing::with('patient')->where('hospital_id', $hospitalId);
                if ($start) $query->where('created_at', '>=', $start);
                if ($end) $query->where('created_at', '<=', $end);
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->invoice_id = 'INV-' . str_pad($item->id, 5, '0', STR_PAD_LEFT);
                    $item->created_at_formatted = $item->created_at->format('d/m/Y');
                    $item['patient.name'] = $item->patient->name ?? '-';
                    $item->total_amount_formatted = number_format($item->total_amount, 0, ',', '.');
                    $item->payment_method = $item->payment_method ?? '-';
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Transaksi', 'value' => $data->count()],
                    ['label' => 'Total Pendapatan (Paid)', 'value' => 'Rp ' . number_format($data->where('status', 'paid')->sum('total_amount'), 0, ',', '.')],
                    ['label' => 'Total Piutang (Unpaid)', 'value' => 'Rp ' . number_format($data->where('status', 'unpaid')->sum('total_amount'), 0, ',', '.')]
                ];
                break;

            case 'obat':
                $response['title'] = 'Laporan Inventory Obat & Farmasi';
                $response['columns'] = [
                    ['key' => 'sku', 'label' => 'Kode SKU'],
                    ['key' => 'name', 'label' => 'Nama Obat'],
                    ['key' => 'category', 'label' => 'Kategori'],
                    ['key' => 'stock', 'label' => 'Stok Tersedia'],
                    ['key' => 'price_formatted', 'label' => 'Harga Satuan (Rp)']
                ];
                
                $query = Medicine::where('hospital_id', $hospitalId);
                if ($start) $query->where('created_at', '>=', $start);
                if ($end) $query->where('created_at', '<=', $end);
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->price_formatted = number_format($item->price, 0, ',', '.');
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Item Obat', 'value' => $data->count()],
                    ['label' => 'Stok Kritis (< 20)', 'value' => $data->where('stock', '<', 20)->count()]
                ];
                break;

            case 'asuransi':
                $response['title'] = 'Laporan Penggunaan Asuransi';
                $response['columns'] = [
                    ['key' => 'invoice_id', 'label' => 'No. Invoice'],
                    ['key' => 'created_at_formatted', 'label' => 'Tanggal Tagihan'],
                    ['key' => 'patient.name', 'label' => 'Nama Pasien'],
                    ['key' => 'status', 'label' => 'Status Tagihan'],
                    ['key' => 'total_amount_formatted', 'label' => 'Total Claim (Rp)']
                ];
                
                $query = Billing::with('patient')->where('hospital_id', $hospitalId)->where('payment_method', 'Asuransi');
                if ($start) $query->where('created_at', '>=', $start);
                if ($end) $query->where('created_at', '<=', $end);
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->invoice_id = 'INV-' . str_pad($item->id, 5, '0', STR_PAD_LEFT);
                    $item->created_at_formatted = $item->created_at->format('d/m/Y');
                    $item['patient.name'] = $item->patient->name ?? '-';
                    $item->total_amount_formatted = number_format($item->total_amount, 0, ',', '.');
                    return $item;
                });
                
                $response['data'] = $data;
                $response['summary'] = [
                    ['label' => 'Total Transaksi Asuransi', 'value' => $data->count()],
                    ['label' => 'Estimasi Total Claim', 'value' => 'Rp ' . number_format($data->sum('total_amount'), 0, ',', '.')]
                ];
                break;
        }

        return $response;
    }
}
