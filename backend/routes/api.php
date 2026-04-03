    <?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Landing\LandingPageController;
use App\Http\Controllers\Auth\AuthController;

// Public Data
Route::get('/landing', [LandingPageController::class, 'index']);

// Authentication Routes
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    
    // SuperAdmin Routes
    Route::prefix('superadmin')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\SuperAdmin\DashboardController::class, 'index']);
        Route::get('hospitals/list', [\App\Http\Controllers\SuperAdmin\HospitalController::class, 'list']);
        Route::apiResource('hospitals', \App\Http\Controllers\SuperAdmin\HospitalController::class);
        Route::get('contracts/{contract}/download', [\App\Http\Controllers\SuperAdmin\ContractController::class, 'downloadDocument'])->name('contracts.download');
        Route::apiResource('contracts', \App\Http\Controllers\SuperAdmin\ContractController::class);
        
        // Invoices
        Route::get('invoices', [\App\Http\Controllers\SuperAdmin\InvoiceController::class, 'index']);
        Route::post('invoices', [\App\Http\Controllers\SuperAdmin\InvoiceController::class, 'store']);
        Route::post('invoices/{invoice}/status', [\App\Http\Controllers\SuperAdmin\InvoiceController::class, 'updateStatus']);

        // User Management
        Route::get('users', [\App\Http\Controllers\SuperAdmin\UserController::class, 'index']);
        Route::patch('users/{id}/status', [\App\Http\Controllers\SuperAdmin\UserController::class, 'updateStatus']);
        Route::patch('users/{id}/reset-password', [\App\Http\Controllers\SuperAdmin\UserController::class, 'resetPassword']);
        Route::delete('users/{id}', [\App\Http\Controllers\SuperAdmin\UserController::class, 'destroy']);

        // Monitoring System
        Route::prefix('monitoring')->group(function () {
            Route::get('/activity-logs', [\App\Http\Controllers\SuperAdmin\MonitoringController::class, 'getActivityLogs']);
            Route::get('/login-history', [\App\Http\Controllers\SuperAdmin\MonitoringController::class, 'getLoginHistory']);
            Route::get('/error-logs', [\App\Http\Controllers\SuperAdmin\MonitoringController::class, 'getErrorLogs']);
            Route::delete('/error-logs/{id}', [\App\Http\Controllers\SuperAdmin\MonitoringController::class, 'deleteErrorLog']);
            Route::delete('/error-logs', [\App\Http\Controllers\SuperAdmin\MonitoringController::class, 'clearErrorLogs']);
        });

        // Usage System
        Route::prefix('usage')->group(function () {
            Route::get('/statistics', [\App\Http\Controllers\SuperAdmin\SystemUsageController::class, 'getStatistics']);
            Route::get('/hospital-activity', [\App\Http\Controllers\SuperAdmin\SystemUsageController::class, 'getHospitalActivity']);
        });

        // Reports System
        Route::prefix('reports')->group(function () {
            Route::get('/hospitals', [\App\Http\Controllers\SuperAdmin\ReportController::class, 'getHospitalReport']);
            Route::get('/revenue', [\App\Http\Controllers\SuperAdmin\ReportController::class, 'getRevenueReport']);
            Route::get('/activity', [\App\Http\Controllers\SuperAdmin\ReportController::class, 'getActivityReport']);
        });
    });

    // Admin Hospital Routes
    Route::prefix('admin-hospital')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\AdminHospital\DashboardController::class, 'index']);
        
        // Dokter Management
        Route::apiResource('doctors', \App\Http\Controllers\AdminHospital\DoctorController::class);
        Route::apiResource('doctor-schedules', \App\Http\Controllers\AdminHospital\DoctorScheduleController::class);

        // Perawat Management
        Route::apiResource('nurses', \App\Http\Controllers\AdminHospital\NurseController::class);

        // Kasir & Staff Management
        Route::apiResource('staff', \App\Http\Controllers\AdminHospital\StaffController::class);

        // Manajemen Pasien
        Route::apiResource('patients', \App\Http\Controllers\AdminHospital\PatientController::class);

        // Appointment & Antrian
        Route::post('appointments/{appointment}/call', [\App\Http\Controllers\AdminHospital\AppointmentController::class, 'callPatient']);
        Route::apiResource('appointments', \App\Http\Controllers\AdminHospital\AppointmentController::class);

        // Medical Records (EMR)
        Route::apiResource('medical-records', \App\Http\Controllers\AdminHospital\MedicalRecordController::class);

        // Pharmacy & Inventory
        Route::apiResource('pharmacy', \App\Http\Controllers\AdminHospital\PharmacyController::class);

        // Billing & Keuangan
        Route::apiResource('billings', \App\Http\Controllers\AdminHospital\BillingController::class);

        // Laporan & Analitik
        Route::get('reports', [\App\Http\Controllers\AdminHospital\ReportController::class, 'index']);

        // Monitoring & Audit
        Route::get('audit', [\App\Http\Controllers\AdminHospital\AuditController::class, 'index']);
    });

    // Doctor Routes
    Route::prefix('doctor')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Doctor\DashboardController::class, 'index']);
        Route::get('/schedule', [\App\Http\Controllers\Doctor\ScheduleController::class, 'getSchedule']);
        Route::get('/appointments', [\App\Http\Controllers\Doctor\ScheduleController::class, 'getAppointments']);
        Route::patch('/appointments/{id}/status', [\App\Http\Controllers\Doctor\ScheduleController::class, 'updateAppointmentStatus']);
        
        // Queue Routes
        Route::get('/queue', [\App\Http\Controllers\Doctor\QueueController::class, 'index']);
        Route::post('/queue/{id}/call', [\App\Http\Controllers\Doctor\QueueController::class, 'callPatient']);
        Route::patch('/queue/{id}/status', [\App\Http\Controllers\Doctor\QueueController::class, 'updateStatus']);
        
        // Patient Routes
        Route::get('/patients', [\App\Http\Controllers\Doctor\PatientController::class, 'index']);
        Route::get('/patients/{id}', [\App\Http\Controllers\Doctor\PatientController::class, 'show']);
        Route::get('/patients/{id}/history', [\App\Http\Controllers\Doctor\PatientController::class, 'history']);
        
        // EMR (Medical Records) Routes
        Route::get('/emr/pending', [\App\Http\Controllers\Doctor\MedicalRecordController::class, 'getPendingAppointments']);
        Route::apiResource('emr', \App\Http\Controllers\Doctor\MedicalRecordController::class)->except(['create', 'edit', 'destroy']);
        Route::delete('/emr/attachments/{attachmentId}', [\App\Http\Controllers\Doctor\MedicalRecordController::class, 'deleteAttachment']);
        
        // E-Prescription Routes
        Route::get('/prescriptions/pending', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'getPending']);
        Route::get('/prescriptions/medicines', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'searchMedicines']);
        Route::get('/prescriptions', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'index']);
        Route::post('/prescriptions', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'store']);
        
        // Medical Orders (Lab & Radiology)
        Route::get('/orders/patients', [\App\Http\Controllers\Doctor\MedicalOrderController::class, 'searchPatients']);
        Route::get('/orders', [\App\Http\Controllers\Doctor\MedicalOrderController::class, 'index']);
        Route::post('/orders', [\App\Http\Controllers\Doctor\MedicalOrderController::class, 'store']);
        
        // Consultation History Routes
        Route::get('/consultations', [\App\Http\Controllers\Doctor\ConsultationHistoryController::class, 'index']);
        Route::get('/consultations/{id}', [\App\Http\Controllers\Doctor\ConsultationHistoryController::class, 'show']);
    });

    // Pharmacy Panel Routes (for farmasi role)
    Route::prefix('pharmacy-panel')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Pharmacy\PharmacyDashboardController::class, 'index']);
        
        // E-Prescription Management
        Route::get('/prescriptions', [\App\Http\Controllers\Pharmacy\PrescriptionController::class, 'index']);
        Route::get('/prescriptions/{id}', [\App\Http\Controllers\Pharmacy\PrescriptionController::class, 'show']);
        Route::patch('/prescriptions/{id}/status', [\App\Http\Controllers\Pharmacy\PrescriptionController::class, 'update']);

        // Master Data Obat (Medicine Management)
        Route::apiResource('medicines', \App\Http\Controllers\Pharmacy\MedicineController::class);

        // Reports & Activity Logs
        Route::prefix('reports')->group(function () {
            Route::get('/', [\App\Http\Controllers\Pharmacy\PharmacyReportController::class, 'index']);
            Route::get('/stats', [\App\Http\Controllers\Pharmacy\PharmacyReportController::class, 'getStatistics']);
            Route::get('/activity-logs', [\App\Http\Controllers\Pharmacy\PharmacyReportController::class, 'getActivityLogs']);
        });
    });

    // Cashier Routes
    Route::prefix('cashier')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Cashier\DashboardController::class, 'index']);
        
        // Billing Management
        Route::get('/billings', [\App\Http\Controllers\Cashier\BillingController::class, 'index']);
        Route::get('/billings/unbilled', [\App\Http\Controllers\Cashier\BillingController::class, 'unbilled']);
        Route::get('/billings/{id}', [\App\Http\Controllers\Cashier\BillingController::class, 'show']);
        Route::post('/billings/generate', [\App\Http\Controllers\Cashier\BillingController::class, 'generate']);
        
        // Payment Management
        Route::get('/payments/pending', [\App\Http\Controllers\Cashier\PaymentController::class, 'pending']);
        Route::post('/payments/{id}/process', [\App\Http\Controllers\Cashier\PaymentController::class, 'process']);
        Route::get('/payments/history', [\App\Http\Controllers\Cashier\PaymentController::class, 'history']);
        
        // Invoice Management
        Route::get('/invoices', [\App\Http\Controllers\Cashier\InvoiceController::class, 'index']);
        Route::get('/invoices/{id}', [\App\Http\Controllers\Cashier\InvoiceController::class, 'show']);

        Route::get('/reports', [\App\Http\Controllers\Cashier\FinancialReportController::class, 'index']);
    });

    // Nurse Routes
    Route::prefix('nurse')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Nurse\DashboardController::class, 'index']);
        
        // Manajemen Pasien
        Route::apiResource('patients', \App\Http\Controllers\Nurse\PatientController::class)->except(['destroy']);

        // Triage
        Route::get('/triages', [\App\Http\Controllers\Nurse\TriageController::class, 'index']);
        Route::post('/triages', [\App\Http\Controllers\Nurse\TriageController::class, 'store']);

        // Queue Management
        Route::get('/queue', [\App\Http\Controllers\Nurse\QueueController::class, 'index']);
        Route::post('/queue/{id}/call', [\App\Http\Controllers\Nurse\QueueController::class, 'callPatient']);
        Route::patch('/queue/{id}/status', [\App\Http\Controllers\Nurse\QueueController::class, 'updateStatus']);

        // Assist Dokter
        Route::get('/assist', [\App\Http\Controllers\Nurse\AssistController::class, 'index']);
        Route::post('/assist/{id}', [\App\Http\Controllers\Nurse\AssistController::class, 'submit']);
    });
});

