<?php

use App\Http\Controllers\Api\V1\Client\AuthController;
use App\Http\Controllers\Api\V1\Client\CheckoutController;
use App\Http\Controllers\Api\V1\Client\ItemController;
use App\Http\Controllers\Api\V1\Client\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes (/api/v1)
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'emailLogin']);
    Route::post('forget-password', [AuthController::class, 'forgetPasswordByEmail']);
    Route::post('verify-otp', [AuthController::class, 'verifyOTP']);
    Route::post('reset-password', [AuthController::class, 'resetPasswordWithOtp']);
    Route::middleware(['auth:api'])->group(function () {
        Route::post('resend-otp', [AuthController::class, 'resendOTP']);
    });
});

Route::middleware(['auth:api'])->group(function () {
    Route::post('broker/register', [AuthController::class, 'brokerCreateAccount']);
    Route::post('company/register', [AuthController::class, 'companyCreateAccount']);
    Route::post('owner/register', [AuthController::class, 'ownerCreateAccount']);

    Route::get('items', [ItemController::class, 'index']);
    Route::get('items/{item}', [ItemController::class, 'show']);

    Route::get('payment-methods', [CheckoutController::class, 'paymentMethods']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders/{order}/checkout', [CheckoutController::class, 'checkout']);
});
