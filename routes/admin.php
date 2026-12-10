<?php

use App\Http\Controllers\Admin\AddressController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CartController as AdminCart;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\FulfillmentController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentMethosController as AdminPaymentMethosController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImagesController;
use App\Http\Controllers\Admin\productVariantsController;
use App\Http\Controllers\Admin\SaleOrdersController;
use App\Http\Controllers\Admin\ShippingMethodsController;
use App\Http\Controllers\Admin\SpecificationsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VariantSpecificationsController;
use App\Http\Controllers\Admin\VisaSimulationController;
use App\Http\Controllers\ShamCashController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:super_admin')->prefix('userAdmin')->group(function () {
    Route::middleware('permission:view users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('/{id}', [UserController::class, 'show']);
    });
    Route::middleware('permission:create users')
        ->post('/', [UserController::class, 'store']);
    Route::middleware('permission:update users')
        ->put('/{id}', [UserController::class, 'update']);
    Route::middleware('permission:delete users')
        ->delete('/{id}', [UserController::class, 'delete']);
});

Route::middleware('role:super_admin')->group(function () {
    Route::get('shAddressAdmin', [AddressController::class, 'index']);
    Route::get('/{id}/shAddressAdmin', [AddressController::class, 'show']);
    Route::post('storeAddressAdmin/{id}/address', [AddressController::class, 'store']);
    Route::put('updateAdressByAdmin/{id}/admin', [AddressController::class, 'update']);
    Route::delete('delAdressByAdmin/{id}/admin', [AddressController::class, 'delete']);
});

Route::middleware(['auth:sanctum', 'permission:view shippingmethod'])
    ->get('getAllShippingMethodsByAdmin', [ShippingMethodsController::class, 'index']);
Route::middleware(['auth:sanctum', 'permission:view shippingmethod'])
    ->get('getShippingMethodByAdmin/{id}', [ShippingMethodsController::class, 'show']);
Route::middleware(['auth:sanctum', 'permission:create shippingmethod'])
    ->post('storeShippingMByAdmin', [ShippingMethodsController::class, 'store']);
Route::middleware(['auth:sanctum', 'permission:update shippingmethod'])
    ->put('updateSHMethByAdmin/{id}/admin', [ShippingMethodsController::class, 'update']);
Route::middleware(['auth:sanctum', 'permission:delete shippingmethod'])
    ->delete('delShMethByAdmin/{id}/admin', [ShippingMethodsController::class, 'destroy']);

Route::middleware(['auth:sanctum', 'permission:view brands'])->group(function () {
    Route::get('indexBrand', [BrandController::class, 'index']);
    Route::get('showBrand/{id}', [BrandController::class, 'show']);
});
Route::middleware(['auth:sanctum', 'permission:create brands'])
    ->post('storeBrand', [BrandController::class, 'store']);
Route::middleware(['auth:sanctum', 'permission:update brands'])
    ->put('updateBrand/{id}', [BrandController::class, 'update']);

Route::middleware(['auth:sanctum', 'permission:delete brands'])
    ->delete('destroyBrand/{id}', [BrandController::class, 'destroy']);

Route::middleware(['auth:sanctum', 'permission:view categories'])->group(function () {
    Route::get('indexCategory', [CategoryController::class, 'index']);
    Route::get('showCategory/{id}', [CategoryController::class, 'show']);
});
Route::middleware(['auth:sanctum', 'permission:create categories'])
    ->post('storeCategory', [CategoryController::class, 'store']);
Route::middleware(['auth:sanctum', 'permission:update categories'])
    ->put('updateCategory/{id}', [CategoryController::class, 'update']);
Route::middleware(['auth:sanctum', 'permission:delete categories'])
    ->delete('destroyCategoyr/{id}', [CategoryController::class, 'destroy']);

Route::middleware('auth:sanctum')
    ->controller(ProductController::class)
    ->prefix('Product')
    ->group(function () {

        Route::get('', 'index')
            ->middleware('permission:view products');

        Route::get('/{id}', 'show')
            ->middleware('permission:view products');

        Route::post('', 'store')
            ->middleware('permission:create products');

        Route::put('/{id}', 'update')
            ->middleware('permission:update products');

        Route::delete('/{id}', 'destroy')
            ->middleware('permission:delete products');
    });

Route::middleware('auth:sanctum')
    ->controller(ProductImagesController::class)
    ->group(function () {
        Route::post('addimage', 'store')
            ->middleware('permission:add images');

        Route::put('updateimage/{id}', 'update')
            ->middleware('permission:update images');

        Route::delete('deleteimage/{id}', 'destroy')
            ->middleware('permission:delete images');
    });

Route::middleware('auth:sanctum')
    ->controller(AdminPaymentMethosController::class)
    ->prefix('paymentmethod')
    ->group(function () {

        Route::get('', 'index')
            ->middleware('permission:view paymentMethods');
        Route::get('/{id}', 'show')
            ->middleware('permission:view paymentMethods');
        Route::post('', 'store')
            ->middleware('permission:add paymentMethods');
        Route::put('/{id}', 'update')
            ->middleware('permission:update paymentMethods');
        Route::delete('/{id}', [AdminPaymentMethosController::class, 'destroy'])
            ->middleware('permission:delete paymentMethods');
    });

Route::middleware('auth:sanctum')
    ->controller(PaymentController::class)->prefix('payments')
    ->group(function () {
        Route::get('', 'index')
            ->name('payments.index')
            ->middleware('permission:view payment');

        Route::get('/{id}', 'show')
            ->name('payments.show')
            ->middleware('permission:view payment');
    });
Route::middleware('auth:sanctum')->group(function () {

    Route::patch('/payments/{id}/confirm', [
        PaymentController::class,
        'confirmpayment',
    ])->name('payments.confirm')->middleware('permission:confirm payment');
});

Route::middleware(['auth:sanctum', 'permission:update paymentMethods'])
    ->post('admin/payment-methods/sham-cash/qr', [ShamCashController::class, 'upload']);

Route::middleware(['auth:sanctum', 'permission:confirm payment'])->group(function () {
    Route::post('admin/payment-sandbox/visa', [VisaSimulationController::class, 'simulate']);
});

Route::middleware('auth:sanctum')
    ->controller(productVariantsController::class)
    ->group(function () {

        Route::prefix('showVariant')
            ->middleware('permission:view variantProducts')
            ->group(function () {
                Route::get('', 'index');
                Route::get('/{id}', 'show');
            });

        Route::post('storevariant', 'store')
            ->middleware('permission:add variantProducts');

        Route::put('updateVariant/{id}', 'update')
            ->middleware('permission:update variantProducts');

        Route::delete('deletevariant/{id}', 'destroy')
            ->middleware('permission:delete variantProducts');
    });

Route::middleware('auth:sanctum')
    ->prefix('AdminSpecification')
    ->controller(SpecificationsController::class)
    ->group(function () {

        Route::middleware('permission:view specification')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
        });

        Route::post('/', 'store')
            ->middleware('permission:add specification');

        Route::put('/{id}', 'update')
            ->middleware('permission:update specification');

        Route::delete('/{id}', 'destroy')
            ->middleware('permission:delete specification');
    });

Route::middleware('auth:sanctum')
    ->prefix('Adminvariantspecification')->controller(VariantSpecificationsController::class)
    ->group(function () {

        Route::middleware('permission:view variantspecification')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
        });

        Route::post('/', 'store')
            ->middleware('permission:add variantspecification');

        Route::put('/{id}', 'update')
            ->middleware('permission:update variantspecification');

        Route::delete('/{id}', 'destroy')
            ->middleware('permission:delete variantspecification');
    });

Route::middleware('auth:sanctum')
    ->prefix('Admininventory')->controller(InventoryController::class)
    ->group(function () {

        Route::middleware('permission:view inventories')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
        });

        Route::post('/', 'store')
            ->middleware('permission:add inventories');
        Route::put('/', 'Internal_Issuance')
            ->middleware('permission:update inventories');
        Route::put('/{id}', 'update')
            ->middleware('permission:update inventories');
    });

Route::middleware('auth:sanctum')
    ->prefix('CartAdmin')
    ->controller(AdminCart::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('permission:view carts');
        Route::get('/{id}', 'show')
            ->whereNumber('id')
            ->middleware('permission:view carts');
    });

Route::middleware('auth:sanctum')
    ->prefix('saleOrder')
    ->group(function () {
        Route::get('/', [SaleOrdersController::class, 'index'])
            ->name('orders.index')
            ->middleware('permission:view saleOrder');
        Route::get('/{id}', [SaleOrdersController::class, 'show'])
            ->name('orders.show')
            ->middleware('permission:view saleOrder');
        Route::patch('/{order_id}/cancel', [SaleOrdersController::class, 'Cancel_Order'])
            ->middleware('permission:update saleOrder');
        Route::patch('/{id}/shipment', [FulfillmentController::class, 'shipment'])
            ->name('orders.shipment')
            ->middleware('permission:update saleOrder');
        Route::patch('/{id}/returns/{returnId}', [FulfillmentController::class, 'updateReturn'])
            ->middleware('permission:update saleOrder');
    });

Route::middleware(['auth:sanctum', 'permission:view invoices'])
    ->prefix('Admininvoices')
    ->controller(InvoiceController::class)
    ->group(function () {
        Route::get('/', 'index')->name('invoices.index');
        Route::get('/{id}', 'show')->name('invoices.show');
    });

Route::middleware(['auth:sanctum', 'permission:view currencies'])
    ->prefix('Admincurrencies')
    ->controller(CurrencyController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::get('/{id}/history', 'history');

        Route::middleware('permission:manage currencies')->group(function () {
            Route::post('/', 'store');
            Route::put('/{id}', 'update');
            Route::delete('/{id}', 'destroy');
        });
    });
