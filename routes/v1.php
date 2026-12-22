<?php

use App\Http\Controllers\Api\V1\Client\AuthController;
use App\Http\Controllers\Api\V1\Client\CheckoutController;
use App\Http\Controllers\Api\V1\Client\ItemController;
use App\Http\Controllers\Api\V1\Client\OrderController;
use App\Http\Controllers\Api\V1\Client\PropertyController;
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

Route::get('properties', [PropertyController::class, 'index']);
Route::get('properties/{property}', [PropertyController::class, 'show']);

Route::middleware(['auth:api'])->group(function () {
    Route::post('broker/register', [AuthController::class, 'brokerCreateAccount']);
    Route::post('company/register', [AuthController::class, 'companyCreateAccount']);
    Route::post('owner/register', [AuthController::class, 'ownerCreateAccount']);

    Route::post('properties', [PropertyController::class, 'store']);
    Route::match(['put', 'patch'], 'properties/{property}', [PropertyController::class, 'update']);
    Route::delete('properties/{property}', [PropertyController::class, 'destroy']);

    Route::get('items', [ItemController::class, 'index']);
    Route::get('items/{item}', [ItemController::class, 'show']);

    Route::get('payment-methods', [CheckoutController::class, 'paymentMethods']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders/{order}/checkout', [CheckoutController::class, 'checkout']);
});
