<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfessionalController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Public\BookingController as PublicBookingController;
use App\Http\Controllers\Public\StorefrontController;
use App\Http\Middleware\ResolveTenantFromSlug;
use App\Http\Middleware\ResolveTenantFromUser;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', ResolveTenantFromUser::class])->group(function (): void {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::get('dashboard', DashboardController::class);
    Route::apiResource('services', ServiceController::class)->except('show');
    Route::apiResource('professionals', ProfessionalController::class)->except('show');
    Route::get('bookings', [AdminBookingController::class, 'index']);
    Route::patch('bookings/{booking:public_id}/cancel', [AdminBookingController::class, 'cancel']);
});

Route::prefix('public/{tenantSlug}')
    ->middleware(['throttle:public-booking', ResolveTenantFromSlug::class])
    ->group(function (): void {
        Route::get('/', [StorefrontController::class, 'show']);
        Route::get('slots', [StorefrontController::class, 'slots']);
        Route::post('bookings', [PublicBookingController::class, 'store']);
        Route::get('bookings/{publicId}', [PublicBookingController::class, 'show']);
        Route::post('bookings/{publicId}/simulate-payment', [PublicBookingController::class, 'simulatePayment']);
    });

Route::post('webhooks/payments', PaymentWebhookController::class);
