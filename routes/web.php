<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WaiterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect(auth()->user()->homeRoute()) : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Customer (scanned from the table QR code)  →  /t/05
|--------------------------------------------------------------------------
*/
Route::prefix('t/{table}')->name('customer.')->controller(CustomerController::class)->group(function () {
    Route::get('/', 'scan')->name('scan');          // QR code lands here → straight to the menu
    Route::get('/home', 'welcome')->name('welcome'); // services: waiter, WiFi, bill, reviews
    Route::get('/menu', 'menu')->name('menu');
    Route::post('/order', 'placeOrder')->name('order.store')->middleware('throttle:20,1');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/live', 'ordersLive')->name('orders.live');
    Route::get('/orders/{order}', 'orderStatus')->name('order.show');
    Route::get('/orders/{order}/live', 'orderLive')->name('order.live');
    Route::get('/bill', 'bill')->name('bill');
    Route::get('/bill/pdf', 'billPdf')->name('bill.pdf');
    Route::get('/receipt/{payment}', 'receipt')->name('receipt');
    Route::post('/bill/request', 'requestBill')->name('bill.request')->middleware('throttle:10,1');
    Route::post('/waiter', 'requestWaiter')->name('waiter')->middleware('throttle:10,1');
    Route::get('/review', 'review')->name('review');
    Route::post('/review', 'storeReview')->name('review.store')->middleware('throttle:5,1');
});

// Razorpay online payment
Route::post('t/{table}/pay/razorpay', [PaymentController::class, 'create'])->name('customer.pay.create')->middleware('throttle:10,1');
Route::post('t/{table}/pay/razorpay/verify', [PaymentController::class, 'verify'])->name('customer.pay.verify')->middleware('throttle:20,1');
Route::post('razorpay/webhook', [PaymentController::class, 'webhook'])->name('razorpay.webhook');

/*
|--------------------------------------------------------------------------
| Staff login
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Kitchen Display (KDS)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kitchen'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('index');
    Route::get('/feed', [KitchenController::class, 'feed'])->name('feed');
    Route::post('/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('status');
});

/*
|--------------------------------------------------------------------------
| Waiter screen
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:waiter'])->prefix('waiter')->name('waiter.')->group(function () {
    Route::get('/', [WaiterController::class, 'index'])->name('index');
    Route::get('/feed', [WaiterController::class, 'feed'])->name('feed');
    Route::post('/requests/{serviceRequest}/done', [WaiterController::class, 'completeRequest'])->name('request.done');
    Route::post('/orders/{order}/served', [WaiterController::class, 'serve'])->name('serve');
    Route::post('/tables/{table}/paid', [WaiterController::class, 'markPaid'])->name('paid');
});

/*
|--------------------------------------------------------------------------
| Owner Dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications');

    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create', 'edit']);

    Route::resource('menu', Admin\MenuItemController::class)->parameters(['menu' => 'menuItem'])->except('show');
    Route::post('menu/{menuItem}/toggle', [Admin\MenuItemController::class, 'toggle'])->name('menu.toggle');

    Route::resource('tables', Admin\TableController::class)->except(['create', 'edit']);
    Route::get('tables/{table}/qr.svg', [Admin\TableController::class, 'qr'])->name('tables.qr');
    Route::get('qr-print', [Admin\TableController::class, 'printAll'])->name('tables.print');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/feed', [Admin\OrderController::class, 'feed'])->name('orders.feed');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order}/paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');

    Route::resource('staff', Admin\StaffController::class)->parameters(['staff' => 'user'])->except(['show', 'create', 'edit']);

    Route::get('sales', [Admin\SalesController::class, 'index'])->name('sales');
    Route::post('sales/send-report', [Admin\SalesController::class, 'sendReport'])->name('sales.send');

    Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments');

    Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
});
