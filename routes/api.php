<?php

use App\Http\Controllers\Admin\InventoryController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/user.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/public.php';

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



