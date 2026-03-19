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
    });
});
