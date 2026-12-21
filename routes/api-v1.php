<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\GeneralController;
use App\Http\Controllers\Api\V1\Client\AuthController;
use App\Http\Controllers\Api\V1\Client\CompanyEmployeeController;
use App\Http\Controllers\Api\V1\Client\ItemController;
use App\Http\Controllers\Api\V1\Client\OrderController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::controller(GeneralController::class)->group(function(){
    Route::get("cities/all","citiesIndex");

//Route::get('terms-and-conditions', 'getTermsAndConditions');

    #Static pages 
    Route::prefix("statis-pages")->group(function(){
            Route::get('terms-and-conditions', 'getTermsAndConditions');

    });
});


Route::prefix("auth")->group(function () {
    Route::middleware(["auth:api"])->group(function () {
        Route::post('resend-otp', [AuthController::class, 'resendOTP']); #
        Route::post('verify-otp', [AuthController::class, 'verifyOTP']); #
        Route::post('logout', [AuthController::class, 'logout']); #
        Route::get('profile', [AuthController::class, 'profile']); #
        Route::post('change-mobile', [AuthController::class, 'changeMobile']); #
        Route::post('mobile-verify-otp', [AuthController::class, 'mobileVerifyOTP']); #

        Route::post('chang-password', [AuthController::class, 'changePassword']); #
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
        Route::delete('delete-account', [AuthController::class, 'deleteAccount']);
    });
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forget-password', [AuthController::class, 'forgetPassword']);
    Route::post('send-otp', [AuthController::class, 'sendOTP']);

   

    Route::prefix("broker")->group(function () {
        Route::post('register', [AuthController::class, 'brokerRegister']);
        Route::post('login', [AuthController::class, 'brokerLogin']);
    });

    Route::prefix("company")->group(function () {
        Route::post('register', [AuthController::class, 'companyRegister']);
        Route::post('login', [AuthController::class, 'companyLogin']);
    });

    Route::post('employee/activate', [AuthController::class, 'activateCompanyEmployee']);
   
    
});


Route::middleware(["auth:api"])->group(function () {

    # User data
    Route::post("individual/update-profile", [AuthController::class,"individualUpdateProfile"]);

    # Company Employees
    Route::prefix("company/employees")->controller(CompanyEmployeeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/{employee}/resend-invitation', 'resendInvitation');
    });

    # Items
    Route::get('items', [ItemController::class, 'index']);
    Route::get('items/{item}', [ItemController::class, 'show']);

    # Orders
    Route::get('payment-methods', [OrderController::class, 'paymentMethods']);
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders/{order}/pay', [OrderController::class, 'pay']);
    Route::post('orders/{order}/pay-online', [OrderController::class, 'payOnline']);

    # Chat
    include __DIR__ . '/chat.php';
});
