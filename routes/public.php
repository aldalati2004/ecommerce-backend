<?php

use App\Http\Controllers\Public\BestsellerController;
use App\Http\Controllers\Public\BrandController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CurrencyController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\ProductImagesController;
use App\Http\Controllers\Public\productVariantsController;
use App\Http\Controllers\User\PaymentMethosController;
use App\Http\Controllers\Public\ShippingMethodsController;
use App\Http\Controllers\Public\SpecificationsController;
use App\Http\Controllers\Public\VariantSpecificationsController;
use Illuminate\Support\Facades\Route;

Route::prefix('shippingmethodpublic')
    ->controller(ShippingMethodsController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });

Route::prefix('viewbrandPublic')
    ->controller(BrandController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });

Route::prefix('viewCategoryPublic')
    ->controller(CategoryController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });

Route::prefix('productsPublic')
    ->controller(ProductController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });

Route::prefix('productsImagePublic')
    ->controller(ProductImagesController::class)
    ->group(function () {
        Route::get('/{productId}/images/{imageId}', 'showProductImage');
        Route::get('', 'index');
        Route::get('/{productId}', 'show');
    });

Route::prefix('publicproductVariants')
    ->controller(productVariantsController::class)
    ->group(function () {
        Route::get('/{productId}/variant/{variantId}', 'viewoneversionproduct');
        Route::get('/{productId}', 'indexByProduct');
        Route::get('', 'index');
    });

Route::prefix('Publicspecification')
    ->controller(SpecificationsController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });

Route::prefix('Publicspecificationvariant')
    ->controller(VariantSpecificationsController::class)
    ->group(function () {
        Route::get('', 'index');
        Route::get('/{id}', 'show');
    });
Route::prefix('bestseller')
    ->controller(BestsellerController::class)
    ->group(function () {
        Route::get('', 'bestseller');
    });
Route::prefix('currencies')
    ->controller(CurrencyController::class)
    ->group(function () {
        Route::get('', 'index');
    });

Route::get('sham-cash/currencies', [CurrencyController::class, 'shamCash']);
Route::get('storefront/payment-methods', [PaymentMethosController::class, 'storefront']);
