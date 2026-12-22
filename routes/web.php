<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Restaurant\FloorPlanController;
use App\Http\Controllers\Api\RestaurantAreaController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ModifierGroupController;
use App\Http\Controllers\ModifierOptionController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\FiscalConfigurationController;
use App\Http\Controllers\TrustedDeviceController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\BillingReportController;
use App\Http\Controllers\TransactionHistoryController;
use App\Http\Controllers\ServiceMonitorController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\DashboardController;

Route::get('/pwa-icon/{size}.png', function (int $size) {
    abort_unless(in_array($size, [192, 512], true), 404);
    return response(base64_decode(file_get_contents(resource_path("pwa/icon-{$size}.b64")), true))
        ->header('Content-Type', 'image/png')
        ->header('Cache-Control', 'public, max-age=86400');
})->whereNumber('size');

Route::get('/', [LoginController::class, 'home'])->name('home');


/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');

});


/*
|--------------------------------------------------------------------------
| Sistema protegido
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/transactions', [TransactionHistoryController::class, 'index'])
        ->name('transactions.index')
        ->middleware('permission:reports.view');

    Route::get('/transactions/{checkoutAccount}', [TransactionHistoryController::class, 'show'])
        ->name('transactions.show')
        ->middleware('permission:reports.view');

    Route::get('/services', [ServiceMonitorController::class, 'index'])
        ->name('services.index')
        ->middleware('permission:reports.view');

    Route::get('/services/{serviceTransaction}', [ServiceMonitorController::class, 'show'])
        ->name('services.show')
        ->middleware('permission:reports.view');

    Route::get('/reports/billing', [BillingReportController::class, 'index'])
        ->name('reports.billing')
        ->middleware('permission:reports.view');

    Route::get('/reports/billing/invoices/{invoice}', [BillingReportController::class, 'showInvoice'])
        ->name('reports.billing.invoice')
        ->middleware('permission:reports.view');

    Route::get('/reports/billing/export', [BillingReportController::class, 'export'])
        ->name('reports.billing.export')
        ->middleware(['permission:reports.view', 'permission:reports.export']);

    Route::resource('clients', ClientController::class)
        ->except(['show'])
        ->middlewareFor('index', 'permission:clients.view')
        ->middlewareFor('create', 'permission:clients.create')
        ->middlewareFor('store', 'permission:clients.create')
        ->middlewareFor('edit', 'permission:clients.edit')
        ->middlewareFor('update', 'permission:clients.edit')
        ->middlewareFor('destroy', 'permission:clients.delete');

    Route::resource('printers', PrinterController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('role:Administrador');

    Route::get('/discounts', [DiscountController::class, 'index'])->name('discounts.index')->middleware('role:Administrador');
    Route::post('/discounts', [DiscountController::class, 'store'])->name('discounts.store')->middleware('role:Administrador');
    Route::put('/discounts/{discount}', [DiscountController::class, 'update'])->name('discounts.update')->middleware('role:Administrador');
    Route::delete('/discounts/{discount}', [DiscountController::class, 'destroy'])->name('discounts.destroy')->middleware('role:Administrador');

    Route::resource('trusted-devices', TrustedDeviceController::class)
        ->only(['index', 'destroy'])
        ->middleware('role:Administrador');

    Route::get('/fiscal-configuration', [FiscalConfigurationController::class, 'edit'])
        ->name('fiscal-configuration.edit')
        ->middleware('permission:fiscal_configuration.view');

    Route::patch('/fiscal-configuration', [FiscalConfigurationController::class, 'update'])
        ->name('fiscal-configuration.update')
        ->middleware('permission:fiscal_configuration.edit');

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', DashboardController::class)
        ->name('dashboard');

    Route::view('/profile', 'profile.edit')
        ->name('profile.edit');


    /*
    |--------------------------------------------------------------------------
    | Usuarios
    |--------------------------------------------------------------------------
    */

 Route::resource('users', UserController::class)
    ->middlewareFor('index', 'permission:users.view')
    ->middlewareFor('create', 'permission:users.create')
    ->middlewareFor('store', 'permission:users.create')
    ->middlewareFor('edit', 'permission:users.edit')
    ->middlewareFor('update', 'permission:users.edit')
    ->middlewareFor('destroy', 'permission:users.delete');

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    */

   Route::resource('roles', RoleController::class)
    ->middlewareFor('index', 'permission:roles.view')
    ->middlewareFor('create', 'permission:roles.create')
    ->middlewareFor('store', 'permission:roles.create')
    ->middlewareFor('edit', 'permission:roles.edit')
    ->middlewareFor('update', 'permission:roles.edit')
    ->middlewareFor('destroy', 'permission:roles.delete');


    /*
    |--------------------------------------------------------------------------
    | Áreas / Salón
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/restaurant-areas',
        [RestaurantAreaController::class, 'index']
    )->middleware('permission:tables.view');


    /*
    |--------------------------------------------------------------------------
    | Editor del salón
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/restaurant/editor',
        [FloorPlanController::class, 'index']
    )->name('restaurant.editor')
     ->middleware('permission:tables.edit');

    Route::middleware('permission:tables.edit')->prefix('restaurant/editor')->group(function () {
        Route::apiResource('restaurant-objects', \App\Http\Controllers\Api\RestaurantObjectController::class);
        Route::apiResource('restaurant-areas', RestaurantAreaController::class)->only(['index', 'store']);
    });


    /*
    |--------------------------------------------------------------------------
    | Categorías de productos
    |--------------------------------------------------------------------------
    */
Route::resource(
    'product-categories',
    ProductCategoryController::class
)
    ->middlewareFor('index', 'permission:product_categories.view')
    ->middlewareFor('create', 'permission:product_categories.create')
    ->middlewareFor('store', 'permission:product_categories.create')
    ->middlewareFor('edit', 'permission:product_categories.edit')
    ->middlewareFor('update', 'permission:product_categories.edit')
    ->middlewareFor('destroy', 'permission:product_categories.delete');


    /*
    |--------------------------------------------------------------------------
    | Productos
    |--------------------------------------------------------------------------
    */
Route::resource('products', ProductController::class)
    ->middlewareFor('index', 'permission:products.view')
    ->middlewareFor('create', 'permission:products.create')
    ->middlewareFor('store', 'permission:products.create')
    ->middlewareFor('edit', 'permission:products.edit')
    ->middlewareFor('update', 'permission:products.edit')
    ->middlewareFor('destroy', 'permission:products.delete');


    /*
    |--------------------------------------------------------------------------
    | Grupos de modificadores
    |--------------------------------------------------------------------------
    */

   Route::resource(
    'modifier-groups',
    ModifierGroupController::class
)
    ->middlewareFor('index', 'permission:modifier_groups.view')
    ->middlewareFor('create', 'permission:modifier_groups.create')
    ->middlewareFor('store', 'permission:modifier_groups.create')
    ->middlewareFor('edit', 'permission:modifier_groups.edit')
    ->middlewareFor('update', 'permission:modifier_groups.edit')
    ->middlewareFor('destroy', 'permission:modifier_groups.delete');


    /*
    |--------------------------------------------------------------------------
    | Opciones de modificadores
    |--------------------------------------------------------------------------
    */

    Route::get(
        'modifier-groups/{modifier_group}/options',
        [ModifierOptionController::class, 'index']
    )
        ->name('modifier-options.index')
        ->middleware('permission:modifier_options.view');

    Route::post(
        'modifier-groups/{modifier_group}/options',
        [ModifierOptionController::class, 'store']
    )
        ->name('modifier-options.store')
        ->middleware('permission:modifier_options.create');

    Route::put(
        'modifier-groups/{modifier_group}/options/{modifier_option}',
        [ModifierOptionController::class, 'update']
    )
        ->name('modifier-options.update')
        ->middleware('permission:modifier_options.edit');

    Route::delete(
        'modifier-groups/{modifier_group}/options/{modifier_option}',
        [ModifierOptionController::class, 'destroy']
    )
        ->name('modifier-options.destroy')
        ->middleware('permission:modifier_options.delete');


    /*
    |--------------------------------------------------------------------------
    | Impuestos
    |--------------------------------------------------------------------------
    */

    Route::resource('taxes', TaxController::class)
    ->middlewareFor('index', 'permission:taxes.view')
    ->middlewareFor('create', 'permission:taxes.create')
    ->middlewareFor('store', 'permission:taxes.create')
    ->middlewareFor('edit', 'permission:taxes.edit')
    ->middlewareFor('update', 'permission:taxes.edit')
    ->middlewareFor('destroy', 'permission:taxes.delete');




Route::middleware(['auth'])->group(function () {
    Route::resource(
        'payment-methods',
        PaymentMethodController::class
    );

    Route::patch(
        'payment-methods/{paymentMethod}/toggle-status',
        [PaymentMethodController::class, 'toggleStatus']
    )->name('payment-methods.toggle-status');
});

});
