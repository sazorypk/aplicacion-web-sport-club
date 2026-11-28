<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MembershipController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\PublicApiController;
use App\Http\Controllers\Api\V1\SedeController;
use App\Http\Middleware\SendApiTelemetry;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(SendApiTelemetry::class)->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::apiResource('plans', PlanController::class);
        Route::apiResource('sedes', SedeController::class)->only(['index', 'show']);
        Route::apiResource('memberships', MembershipController::class);
        Route::apiResource('payments', PaymentController::class);

        Route::get('/departamentos', [PublicApiController::class, 'departamentos'])->name('departamentos');
        Route::get('/sedes/{sede}/clima', [PublicApiController::class, 'climaSede'])->name('sedes.clima');
    });
});
