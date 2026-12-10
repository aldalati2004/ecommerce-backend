<?php

use App\Http\Controllers\Admin\ManagerSessionController;
use App\Http\Controllers\Admin\CommerceOverviewController;
use App\Http\Controllers\Admin\OwnerSessionController;
use App\Http\Controllers\Admin\StaffWorkspaceController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\OrderNotificationsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['store.customer', 'email.confirmed'])->group(__DIR__.'/user.php');
require __DIR__.'/auth.php';
Route::post('logout', [LogoutController::class, 'logout'])->middleware('auth:sanctum');
Route::middleware(['auth:sanctum', 'email.confirmed', 'store.admin'])->group(__DIR__.'/admin.php');
require __DIR__.'/public.php';

Route::get('stores', [StoreController::class, 'publicIndex']);
Route::get('stores/{store}/branches', [StoreController::class, 'branches']);
Route::get('admin/manager-session', ManagerSessionController::class)->middleware(['auth:sanctum', 'email.confirmed']);
Route::get('admin/owner-session', OwnerSessionController::class)->middleware(['auth:sanctum', 'email.confirmed', 'role:super_admin']);
Route::get('admin/staff-workspace', StaffWorkspaceController::class)->middleware(['auth:sanctum', 'email.confirmed']);
Route::get('admin/overview', CommerceOverviewController::class)->middleware(['auth:sanctum', 'email.confirmed']);
Route::middleware(['auth:sanctum', 'email.confirmed'])->prefix('admin/stores')->controller(StoreController::class)->group(function () {
    Route::get('', 'index');
    Route::post('', 'store')->middleware('role:super_admin');
    Route::put('{store}', 'update');
    Route::post('{store}/branches', 'createBranch');
    Route::put('{store}/branches/{branch}', 'updateBranch');
    Route::put('{store}/manager', 'manager')->middleware('role:super_admin');
    Route::post('{store}/manager', 'createManager')->middleware('role:super_admin');
    Route::get('{store}/staff', 'staff');
    Route::post('{store}/staff', 'createStaff');
    Route::put('{store}/staff/{user}', 'assignStaff');
    Route::delete('{store}/staff/{user}', 'removeStaff')->middleware('role:super_admin');
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'email.confirmed']);

Route::middleware(['auth:sanctum', 'email.confirmed'])->prefix('notifications')->controller(OrderNotificationsController::class)->group(function () {
    Route::get('/', 'index');
    Route::patch('/read-all', 'readAll');
    Route::patch('/{id}/read', 'read');
});
