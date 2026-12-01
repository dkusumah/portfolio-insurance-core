<?php

use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\CompanyManagementController;
use App\Http\Controllers\Api\V1\Admin\ReferenceManagementController;
use App\Http\Controllers\Api\V1\Admin\UserManagementController;
use App\Http\Controllers\Api\V1\Admin\VerificationManagementController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Claim\ClaimController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InsuredParty\InsuredPartyController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\Policy\PolicyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);

    // Authentication
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Authenticated Client & Portfolio Endpoints
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/master/bootstrap', [MasterDataController::class, 'bootstrap']);

        // Insured Party Module (Holdings, Groups, Insured Parties, Access & Verification)
        Route::prefix('insured-parties')->group(function (): void {
            Route::get('/', [InsuredPartyController::class, 'index']);
            Route::get('/hierarchy', [InsuredPartyController::class, 'hierarchy']);
            Route::post('/', [InsuredPartyController::class, 'store']);
            Route::get('/{id}', [InsuredPartyController::class, 'show']);
            Route::put('/{id}', [InsuredPartyController::class, 'update']);
            Route::delete('/{id}', [InsuredPartyController::class, 'destroy']);
            Route::post('/{id}/access', [InsuredPartyController::class, 'addAccess']);
            Route::delete('/{id}/access/{accessId}', [InsuredPartyController::class, 'removeAccess']);
            Route::post('/{id}/verification-request', [InsuredPartyController::class, 'submitVerification']);
        });

        // Policy Module
        Route::prefix('policies')->group(function (): void {
            Route::get('/', [PolicyController::class, 'index']);
            Route::get('/for-claim', [PolicyController::class, 'forClaim']);
            Route::post('/', [PolicyController::class, 'store']);
            Route::get('/{id}', [PolicyController::class, 'show']);
            Route::put('/{id}', [PolicyController::class, 'update']);
            Route::delete('/{id}', [PolicyController::class, 'destroy']);
            Route::post('/{id}/renew', [PolicyController::class, 'renew']);

            Route::post('/{id}/insurers', [PolicyController::class, 'storeInsurer']);
            Route::delete('/{id}/insurers/{insurerId}', [PolicyController::class, 'destroyInsurer']);

            Route::post('/{id}/installments', [PolicyController::class, 'storeInstallment']);
            Route::put('/{id}/installments/{installmentId}', [PolicyController::class, 'updateInstallment']);
            Route::delete('/{id}/installments/{installmentId}', [PolicyController::class, 'destroyInstallment']);

            Route::post('/{id}/assets', [PolicyController::class, 'storeAsset']);
            Route::delete('/{id}/assets/{assetId}', [PolicyController::class, 'destroyAsset']);

            Route::post('/{id}/comments', [PolicyController::class, 'storeComment']);
            Route::delete('/{id}/comments/{commentId}', [PolicyController::class, 'destroyComment']);
        });

        // Claim Module
        Route::prefix('claims')->group(function (): void {
            Route::get('/', [ClaimController::class, 'index']);
            Route::post('/', [ClaimController::class, 'store']);
            Route::get('/{id}', [ClaimController::class, 'show']);
            Route::put('/{id}', [ClaimController::class, 'update']);
            Route::delete('/{id}', [ClaimController::class, 'destroy']);
            Route::post('/{id}/reserves', [ClaimController::class, 'storeReserve']);
            Route::post('/{id}/comments', [ClaimController::class, 'storeComment']);
            Route::delete('/{id}/comments/{commentId}', [ClaimController::class, 'destroyComment']);
        });

        // Platform Admin Governance Endpoints
        Route::middleware('admin')->prefix('admin')->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'index']);

            Route::get('/companies', [CompanyManagementController::class, 'index']);
            Route::post('/companies', [CompanyManagementController::class, 'store']);
            Route::get('/companies/{id}', [CompanyManagementController::class, 'show']);
            Route::put('/companies/{id}', [CompanyManagementController::class, 'update']);
            Route::delete('/companies/{id}', [CompanyManagementController::class, 'destroy']);

            Route::get('/verifications', [VerificationManagementController::class, 'index']);
            Route::get('/verifications/{id}', [VerificationManagementController::class, 'show']);
            Route::post('/verifications/{id}/approve', [VerificationManagementController::class, 'approve']);
            Route::post('/verifications/{id}/reject', [VerificationManagementController::class, 'reject']);

            Route::get('/references/{resource}', [ReferenceManagementController::class, 'index']);
            Route::post('/references/{resource}', [ReferenceManagementController::class, 'store']);
            Route::put('/references/{resource}/{id}', [ReferenceManagementController::class, 'update']);
            Route::delete('/references/{resource}/{id}', [ReferenceManagementController::class, 'destroy']);

            Route::get('/users', [UserManagementController::class, 'index']);
            Route::post('/users', [UserManagementController::class, 'store']);
            Route::put('/users/{id}', [UserManagementController::class, 'update']);
            Route::post('/users/{id}/toggle-status', [UserManagementController::class, 'toggleStatus']);
        });
    });
});
