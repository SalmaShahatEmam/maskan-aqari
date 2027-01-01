<?php

use App\Http\Controllers\Api\V1\Client\AmenityController;
use App\Http\Controllers\Api\V1\Client\AuthController;
use App\Http\Controllers\Api\V1\Client\BrokerPdfController;
use App\Http\Controllers\Api\V1\Client\CheckoutController;
use App\Http\Controllers\Api\V1\Client\CompanyCommissionPlanController;
use App\Http\Controllers\Api\V1\Client\CompanyProfileController;
use App\Http\Controllers\Api\V1\Client\EmployeeController;
use App\Http\Controllers\Api\V1\Client\EmployeePhoneChangeRequestController;
use App\Http\Controllers\Api\V1\Client\FaqController;
use App\Http\Controllers\Api\V1\Client\ItemController;
use App\Http\Controllers\Api\V1\Client\LookupController;
use App\Http\Controllers\Api\V1\Client\OrderController;
use App\Http\Controllers\Api\V1\Client\PrivacyPolicyController;
use App\Http\Controllers\Api\V1\Client\PropertyController;
use App\Http\Controllers\Api\V1\Client\SavedPropertyController;
use App\Http\Controllers\Api\V1\Client\TermsAndConditionsController;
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
    Route::post('verify-otp', [AuthController::class, 'verifyOTP'])->middleware('throttle:otp-verify');
    Route::post('reset-password', [AuthController::class, 'resetPasswordWithOtp'])->middleware('throttle:otp-verify');
    Route::middleware(['auth:api'])->group(function () {
        Route::post('resend-otp', [AuthController::class, 'resendOTP']);
    });
});

Route::get('governorates', [LookupController::class, 'governorates']);
Route::get('cities', [LookupController::class, 'cities']);
Route::get('locations', [LookupController::class, 'locations']);
Route::get('compounds', [LookupController::class, 'compounds']);
Route::get('amenities', [AmenityController::class, 'index']);
Route::get('faqs', [FaqController::class, 'index']);
Route::post('faqs/{faq}/feedback', [FaqController::class, 'feedback']);
Route::get('privacy-policy', [PrivacyPolicyController::class, 'index']);
Route::get('terms-and-conditions', [TermsAndConditionsController::class, 'index']);
Route::get('properties', [PropertyController::class, 'index']);
Route::get('properties/{property}', [PropertyController::class, 'show']);

Route::middleware(['auth:api'])->group(function () {
    Route::post('broker/register', [AuthController::class, 'brokerCreateAccount']);
    Route::get('broker/home', [PropertyController::class, 'brokerHome']);
    Route::get('broker/properties', [PropertyController::class, 'brokerIndex']);
    Route::post('broker/properties', [PropertyController::class, 'store']);
    Route::post('broker/properties/export-pdf', [BrokerPdfController::class, 'generate']);
    Route::post('company/register', [AuthController::class, 'companyCreateAccount']);
    Route::post('owner/register', [AuthController::class, 'ownerCreateAccount']);

    Route::get('company/home', [PropertyController::class, 'companyHome']);
    Route::get('company/properties', [PropertyController::class, 'companyIndex']);
    Route::get('company/profile', [CompanyProfileController::class, 'show']);
    Route::match(['put', 'patch', 'post'], 'company/profile', [CompanyProfileController::class, 'update']);
    Route::post('company/documents', [CompanyProfileController::class, 'updateDocuments']);

    Route::prefix('company/commission-plans')->controller(CompanyCommissionPlanController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{commissionPlan}', 'show');
        Route::match(['put', 'patch'], '/{commissionPlan}', 'update');
        Route::delete('/{commissionPlan}', 'destroy');
    });

    Route::prefix('company/employees')->controller(EmployeeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{employee}', 'show');
        Route::match(['put', 'patch'], '/{employee}', 'update');
        Route::patch('/{employee}/toggle-active', 'toggleActive');
        Route::post('/{employee}/resend-invitation', 'resendInvitation');
        Route::delete('/{employee}', 'destroy');
    });

    Route::post('company/employees/{employee}/phone-change-requests', [EmployeePhoneChangeRequestController::class, 'store']);
    Route::get('company/phone-change-requests', [EmployeePhoneChangeRequestController::class, 'index']);
    Route::post('company/phone-change-requests/{phoneChangeRequest}/review', [EmployeePhoneChangeRequestController::class, 'review']);

    Route::post('properties', [PropertyController::class, 'store']);
    Route::match(['put', 'patch'], 'properties/{property}', [PropertyController::class, 'update']);
    Route::patch('properties/{property}/availability', [PropertyController::class, 'updateAvailability']);
    Route::delete('properties/{property}/gallery/{mediaId}', [PropertyController::class, 'deleteGalleryImage'])
        ->whereNumber('mediaId');
    Route::delete('properties/{property}', [PropertyController::class, 'destroy']);

    Route::prefix('saved-properties')->controller(SavedPropertyController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/{property}', 'store');
        Route::post('/{property}/toggle', 'toggle');
        Route::delete('/{property}', 'destroy');
    });

    Route::get('items', [ItemController::class, 'index']);
    Route::get('items/{item}', [ItemController::class, 'show']);

    Route::get('payment-methods', [CheckoutController::class, 'paymentMethods']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders/{order}/checkout', [CheckoutController::class, 'checkout']);
});
