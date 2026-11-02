<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\User\AddressController;
use App\Http\Controllers\User\CartController;
use App\Http\Controllers\User\InvoiceController as UserInvoice;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\User\PaymentMethosController;
use App\Http\Controllers\User\SaleOrdersController;
use App\Http\Controllers\User\UserController as UserUserController;
use Illuminate\Support\Facades\Route;

Route::post('logout', [LogoutController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->controller(UserUserController::class)->prefix('userme')->group(function () {
    Route::get('', 'show');
    Route::put('', 'update');
    Route::delete('',  'destroy');
});


Route::middleware('auth:sanctum')->controller(AddressController::class)->prefix('addressuser')->group(function () {
    Route::get('', 'showAdByUser');
    Route::post('',  'storeByUser');
    Route::put('/{id}',  'updateADbyuser');
    Route::delete('/{id}',  'deleteByUser');
});

Route::middleware('auth:sanctum')->controller(SaleOrdersController::class)->prefix('my-orders')->group(function () {
    Route::get('/', 'index');
    Route::get('/{id}', 'show');
});

Route::middleware('auth:sanctum')
    ->controller(PaymentMethosController::class)
    ->prefix('paymeth')
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'viewonePayMeth');
    });
Route::middleware('auth:sanctum')->controller(PaymentController::class)->prefix('paymentuser')->group(function () {
    Route::get('',  'viewmyPayments');
    Route::post('', 'store');
});


Route::middleware('auth:sanctum')
    ->prefix('Cartuser')
    ->controller(CartController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::post('', 'store');
        Route::put('/{cartItemid}', 'update');
        Route::delete('/{variant_id}', 'destroy');
        Route::delete('', 'clear');
    });


Route::middleware('auth:sanctum')
    ->prefix('saleOrder')
    ->controller(SaleOrdersController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::post('', 'checkout');
       
    });

Route::middleware('auth:sanctum')->prefix('invoices')->controller( UserInvoice::class)->group(function(){
     Route::get('', 'index');
     Route::get('/{id}', 'show');
});