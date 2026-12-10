<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegistrationPhoneController;
use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\ResetSessionForCustomerAuth;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'index'])->middleware('cache.headers:private;no_store');

Route::prefix('shop')->name('shop.')->middleware('cache.headers:private;no_store')->controller(StorefrontController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('login', 'loginPage')->name('login');
    Route::get('register', 'registerPage')->name('register');
    Route::get('verify-email', [EmailVerificationController::class, 'show'])->name('verify-email');
    Route::middleware(ResetSessionForCustomerAuth::class)->group(function () {
        Route::post('login', 'login')->middleware('throttle:8,1')->name('authenticate');
        Route::post('register', 'register')->middleware('throttle:8,1')->name('signup');
        Route::post('register/phone-code', [RegistrationPhoneController::class, 'send'])->middleware('throttle:customer-phone-request')->name('register-phone-code');
        Route::post('verify-email', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('submit-email-code');
        Route::post('resend-code', [EmailVerificationController::class, 'resend'])->middleware('throttle:10,1')->name('resend-email-code');
    });
    Route::post('logout', 'logout')->middleware(['auth:web', 'role:user'])->name('logout');
});

Route::prefix('panel')->name('panel.')->middleware('cache.headers:private;no_store')->controller(DashboardController::class)->group(function () {
    Route::get('login', 'loginPage')->name('login');
    Route::post('login', 'login')->middleware('throttle:8,1')->name('authenticate');

    Route::middleware('auth:web')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('owner', 'show')->defaults('dashboard', 'owner')->name('owner');
        Route::get('manager', 'show')->defaults('dashboard', 'manager')->name('manager');
        Route::get('branch-manager', 'show')->defaults('dashboard', 'branch-manager')->name('branch-manager');
        Route::get('accountant', 'show')->defaults('dashboard', 'accountant')->name('accountant');
        Route::get('cashier', 'show')->defaults('dashboard', 'cashier')->name('cashier');
        Route::post('logout', 'logout')->name('logout');
    });
});
