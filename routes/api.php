<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RestaurantObjectController;
use App\Http\Controllers\Api\RestaurantAreaController;
use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FloorPlanController;
use App\Http\Controllers\Api\TableOperationsController;
use App\Http\Controllers\Api\SplitPreAccountController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Api\ProductCatalogController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\FiscalConfigurationController;
use App\Http\Controllers\PreAccountController;
use App\Http\Controllers\Api\PrinterController as ApiPrinterController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\CashRegisterController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\Api\CheckoutAccountReopenController;


Route::apiResource(
    'restaurant-objects',
    RestaurantObjectController::class
);


Route::apiResource('restaurant-areas', RestaurantAreaController::class);
Route::post('/device/register', [DeviceController::class, 'register']);
Route::post('/device/check', [DeviceController::class, 'check']);
Route::post('/auth/pin', [AuthController::class, 'loginWithPin']);
Route::post('/login/pin', [AuthController::class, 'loginWithPin']);
Route::middleware('auth:sanctum')->post('/auth/logout', [AuthController::class, 'logout']);
Route::middleware(['auth:sanctum', 'permission:clients.view'])->get('/clients', [ClientController::class, 'index']);
Route::middleware(['auth:sanctum', 'permission:clients.view'])->get('/clients/{client}', [ClientController::class, 'show']);
Route::middleware(['auth:sanctum', 'permission:clients.create'])->post('/clients', [ClientController::class, 'store']);
Route::middleware(['auth:sanctum', 'permission:clients.edit'])->put('/clients/{client}', [ClientController::class, 'update']);
Route::middleware(['auth:sanctum', 'permission:clients.delete'])->delete('/clients/{client}', [ClientController::class, 'destroy']);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay',
])->get('/fiscal-configuration', [FiscalConfigurationController::class, 'showForPos']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.discount'])->get('/discounts/active', [DiscountController::class, 'active']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.discount'])->post('/tables/{tableId}/pre-account/discounts', [PreAccountController::class, 'applyDiscount']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.discount'])->post('/checkout-accounts/{accountId}/discounts', [DiscountController::class, 'apply']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.discount'])->put('/checkout-accounts/{accountId}/discounts/{applicationId}', [DiscountController::class, 'replace']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.discount'])->delete('/checkout-accounts/{accountId}/discounts/{applicationId}', [DiscountController::class, 'remove']);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay|pos.cash.close_x|pos.cash.close_z',
])->get('/printers', [ApiPrinterController::class, 'index']);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay',
])->get('/tables/{tableId}/pre-account', [PreAccountController::class, 'show']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.split|pos.checkout.view|pos.checkout.pay'])
    ->get('/tables/{tableId}/split-pre-accounts', [SplitPreAccountController::class, 'show']);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.split'])
    ->post('/tables/{tableId}/split-pre-accounts', [SplitPreAccountController::class, 'store']);
Route::middleware(['auth:sanctum', 'permission:pos.orders.view'])->group(function () {
    Route::get('/floor-plan', [FloorPlanController::class, 'index']);
    Route::get('/orders/table/{tableId}', [OrderController::class, 'showForTable']);
    Route::get('/orders/table/{tableId}/history', [OrderController::class, 'historyForTable']);
    Route::get('/orders/table/{tableId}/active', [OrderController::class, 'showActiveForTable']);
    Route::get('/orders/{orderId}', [OrderController::class, 'show']);
    Route::get('/catalog', [ProductCatalogController::class, 'index']);
    Route::get('/catalog/products/{productId}', [ProductCatalogController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'permission:pos.orders.view|pos.checkout.reopen_account'])->get(
    '/tables/{tableId}/invoices',
    [InvoiceController::class, 'indexForTable']
);

Route::middleware(['auth:sanctum', 'permission:pos.tables.reassign_waiter'])->group(function () {
    Route::get('/tables/assignable-waiters', [FloorPlanController::class, 'assignableWaiters']);
    Route::patch('/tables/{tableId}/waiter', [FloorPlanController::class, 'reassignWaiter']);
});

Route::middleware(['auth:sanctum', 'permission:pos.tables.release'])->patch('/tables/{tableId}/release', [TableOperationsController::class, 'release']);
Route::middleware(['auth:sanctum', 'permission:pos.tables.claim'])->patch('/tables/{tableId}/claim', [TableOperationsController::class, 'claim']);
Route::middleware(['auth:sanctum', 'permission:pos.tables.transfer'])->group(function () {
    Route::get('/tables/{tableId}/transfer-items', [TableOperationsController::class, 'items']);
    Route::post('/tables/{tableId}/transfer', [TableOperationsController::class, 'transfer']);
});

Route::middleware(['auth:sanctum', 'permission:pos.orders.create'])->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/orders/{orderId}/items', [OrderController::class, 'addItem']);
});

Route::middleware(['auth:sanctum', 'permission:pos.orders.edit'])->group(function () {
    Route::put('/orders/{orderId}/items/{itemId}', [OrderController::class, 'updateItem']);
    Route::delete('/orders/{orderId}/items/{itemId}', [OrderController::class, 'deleteItem']);
});

Route::middleware(['auth:sanctum', 'permission:pos.orders.delete'])->delete(
    '/orders/{orderId}',
    [OrderController::class, 'destroy']
);

Route::middleware(['auth:sanctum', 'permission:pos.orders.receive'])->post(
    '/orders/{orderId}/items/{itemId}/received',
    [OrderController::class, 'markItemReceived']
);

Route::middleware(['auth:sanctum', 'permission:pos.orders.send'])->post(
    '/orders/{orderId}/send-to-kitchen',
    [OrderController::class, 'sendToKitchen']
);
Route::middleware(['auth:sanctum', 'permission:pos.orders.send'])->post(
    '/orders/{orderId}/kitchen-print-results',
    [OrderController::class, 'recordKitchenPrintResults']
);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay|pos.pre_account.split',
])->get(
    '/tables/{tableId}/checkout',
    [OrderController::class, 'checkout']
);



Route::middleware(['auth:sanctum', 'permission:pos.checkout.close'])->post(
    '/tables/{tableId}/checkout/accounts',
    [OrderController::class, 'createCheckoutAccount']
);
Route::middleware(['auth:sanctum', 'permission:pos.checkout.close'])->patch(
    '/checkout-accounts/{accountId}/client',
    [OrderController::class, 'updateCheckoutAccountClient']
);
Route::middleware(['auth:sanctum', 'permission:pos.checkout.close'])->post(
    '/tables/{tableId}/checkout/clear-empty-accounts',
    [OrderController::class, 'clearEmptyCheckoutAccounts']
);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay',
])->get(
    '/tables/{tableId}/checkout/open-account',
    [OrderController::class, 'getOpenCheckoutAccount']
);
Route::middleware(['auth:sanctum', 'permission:pos.pre_account.split'])->post(
    '/tables/{tableId}/checkout/split-account',
    [OrderController::class, 'createAccountFromSelectedItems']
);
Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay',
])->get(

    '/checkout-accounts/{accountId}',

    [OrderController::class, 'showCheckoutAccount']

);



Route::middleware([
    'auth:sanctum',
    'permission:pos.checkout.view|pos.checkout.close|pos.checkout.pay',
])->get(
    '/payment-methods/active',
    [PaymentMethodController::class, 'activeMethods']
);



Route::middleware(['auth:sanctum', 'permission:pos.checkout.pay'])->post(
    '/checkout-accounts/{accountId}/payments',
    [PaymentController::class, 'store']
);
Route::middleware(['auth:sanctum', 'permission:pos.checkout.pay'])->post(
    '/checkout-accounts/{accountId}/finalize',
    [PaymentController::class, 'finalize']
);

Route::middleware(['auth:sanctum', 'permission:pos.checkout.reopen_account'])->post(
    '/checkout-accounts/{accountId}/reopen',
    [CheckoutAccountReopenController::class, 'store']
);

Route::middleware([
    'auth:sanctum',
    'permission:pos.cash.view|pos.cash.entry|pos.cash.exit|pos.cash.close_x|pos.cash.close_z',
])->get('/cash-register/state', [CashRegisterController::class, 'state']);
Route::middleware(['auth:sanctum', 'permission:pos.cash.entry'])->post(
    '/cash-register/entries', [CashRegisterController::class, 'entry']
);
Route::middleware(['auth:sanctum', 'permission:pos.cash.exit'])->post(
    '/cash-register/exits', [CashRegisterController::class, 'cashOut']
);
Route::middleware(['auth:sanctum', 'permission:pos.cash.close_x'])->group(function () {
    Route::get('/cash-register/closings/x/preview', [CashRegisterController::class, 'previewX']);
    Route::post('/cash-register/closings/x', [CashRegisterController::class, 'closeX']);
});
Route::middleware(['auth:sanctum', 'permission:pos.cash.close_z'])->group(function () {
    Route::get('/cash-register/closings/z/preview', [CashRegisterController::class, 'previewZ']);
    Route::post('/cash-register/closings/z', [CashRegisterController::class, 'closeZ']);
});
