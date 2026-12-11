<?php

use App\Http\Controllers\Auth\CustomerPasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegistrationPhoneController;
use Illuminate\Support\Facades\Route;

Route::post('reg', [RegisterController::class, 'register'])->middleware('throttle:8,1');
Route::post('password/forgot', [CustomerPasswordResetController::class, 'send'])->middleware('throttle:customer-password-request');
Route::post('password/reset', [CustomerPasswordResetController::class, 'update'])->middleware('throttle:customer-password-update');
Route::get('registration/phone', [RegistrationPhoneController::class, 'status']);
Route::post('registration/phone/code', [RegistrationPhoneController::class, 'send'])->middleware('throttle:customer-phone-request');
Route::middleware('throttle:10,1')->prefix('email')->group(function () {
    Route::post('verify', [EmailVerificationController::class, 'verify']);
    Route::post('resend', [EmailVerificationController::class, 'resend']);
});
Route::post('login', [LoginController::class, 'login'])->middleware('throttle:api-login');
