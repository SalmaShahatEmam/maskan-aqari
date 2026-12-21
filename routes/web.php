<?php

use App\Http\Controllers\Api\V1\Transaction\PaymentController;
use App\Http\Controllers\Api\V1\Transaction\PaymobController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

# Payment Routes
Route::controller(PaymentController::class)
    ->prefix('payment')
    ->as('payment.')->group(function () {
        Route::any('/create-invoice', 'createInvoice')->name('create-invoice');
        Route::any('/callback-pay-invoice', 'callbackPayInvoice')->name('callback-pay-invoice');
});

# Paymob Payment Routes
Route::controller(PaymobController::class)
    ->prefix('payment/paymob')
    ->as('payment.paymob.')
    ->group(function () {
        Route::post('/webhook', 'webhook')->name('webhook');
        Route::get('/callback', 'callback')->name('callback');
    });


Route::get('admin/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'], true)) {
        session(['filament_locale' => $locale]);
    }

    return back();
})->name('filament.admin.locale');

Route::get('/', function () {
    return view('welcome');
});
