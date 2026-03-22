<?php

namespace App\Services\AdminHospital;

use App\Models\ActivityLog;
use Carbon\Carbon;

class AuditService
{
    /**
     * Get aggregated audit logs based on requested type.
     */
    public function getAuditLogs(int $hospitalId, string $type, ?string $startDate, ?string $endDate)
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

        // Ensure users belong directly to the requesting hospital ID.
        $query = ActivityLog::with('user')
            ->whereHas('user', function($q) use ($hospitalId) {
                $q->where('hospital_id', $hospitalId);
            });

        if ($start) $query->where('created_at', '>=', $start);
        if ($end) $query->where('created_at', '<=', $end);

        switch ($type) {
            case 'activity':
                $response['title'] = 'Log Aktivitas Sistem';
                $response['columns'] = [
                    ['key' => 'created_at_formatted', 'label' => 'Waktu Kejadian (WIB)'],
                    ['key' => 'user.name', 'label' => 'Nama User'],
                    ['key' => 'user.role', 'label' => 'Peran (Role)'],
                    ['key' => 'action', 'label' => 'Tindakan'],
                    ['key' => 'description', 'label' => 'Deskripsi Aktivitas'],
                    ['key' => 'ip_address', 'label' => 'IP Address']
                ];
                
                $data = $query->latest()->get()->map(function($item) {
                    $item->created_at_formatted = $item->created_at->format('d/m/Y H:i:s');
                    $item['user.name'] = $item->user->name ?? 'System';
                    $item['user.role'] = $item->user->role ?? '-';
                    return $item;
                });
                
                $response['summary'] = [
                    ['label' => 'Total Record Aktivitas', 'value' => $data->count()]
                ];
                break;

            case 'login':
                $response['title'] = 'Riwayat Login Server & Authentication';
                $response['columns'] = [
                    ['key' => 'created_at_formatted', 'label' => 'Waktu Aktivitas (WIB)'],
                    ['key' => 'user.name', 'label' => 'Nama User'],
                    ['key' => 'user.email', 'label' => 'Email'],
                    ['key' => 'action', 'label' => 'Tipe Akses'],
                    ['key' => 'ip_address', 'label' => 'IP Address'],
                    ['key' => 'user_agent', 'label' => 'Perangkat & Browser']
                ];
                
                $query->whereIn('action', ['login', 'logout', 'failed_login']);
                $data = $query->latest()->get()->map(function($item) {
                    $item->created_at_formatted = $item->created_at->format('d/m/Y H:i:s');
                    $item['user.name'] = $item->user->name ?? 'System';
                    $item['user.email'] = $item->user->email ?? '-';
                    return $item;
                });
                
                $totalLogin = $data->where('action', 'login')->count();
                $totalLogout = $data->where('action', 'logout')->count();
                
                $response['summary'] = [
                    ['label' => 'Total Sesi (Login & Logout)', 'value' => $data->count()],
                    ['label' => 'Total Login Sukses', 'value' => $totalLogin],
                    ['label' => 'Total Pemutusan Sesi (Logout)', 'value' => $totalLogout]
                ];
                break;

            case 'audit':
                $response['title'] = 'Audit Trail (Perubahan Master Data & Laporan)';
                $response['columns'] = [
                    ['key' => 'created_at_formatted', 'label' => 'Tanggal & Waktu'],
                    ['key' => 'user.name', 'label' => 'Pelaku Mutasi'],
                    ['key' => 'action', 'label' => 'Event Data'],
                    ['key' => 'description', 'label' => 'Rincian Perubahan'],
                    ['key' => 'ip_address', 'label' => 'Terekam Dari (IP)']
                ];
                
                $query->whereNotIn('action', ['login', 'logout', 'failed_login', 'view_page', 'download_report', 'print_report']);
                $data = $query->latest()->get()->map(function($item) {
                    $item->created_at_formatted = $item->created_at->format('d/m/Y H:i:s');
                    $item['user.name'] = $item->user->name ?? 'System';
                    return $item;
                });
                
                $response['summary'] = [
                    ['label' => 'Total Jejak Perubahan Terdeteksi', 'value' => $data->count()]
                ];
                break;
        }

        $response['data'] = $data ?? [];
        return $response;
    }
}
