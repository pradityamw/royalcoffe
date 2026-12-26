<?php

use App\Http\Controllers\Api\CashierShiftController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Auth Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Public QR Ordering Route
Route::get('/order/{table_id}', [OrderPublicController::class, 'show'])->name('order.public');

// Public API for QR Ordering & Call Waiter
Route::prefix('api/public')->group(function () {
    Route::post('/orders', [OrderController::class, 'storePublic'])->middleware('throttle:public-order');
    Route::post('/tables/{table}/call-waiter', [TableController::class, 'callWaiter'])->middleware('throttle:call-waiter');
});

// Authenticated Dashboard Views
Route::middleware('auth')->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('role:owner')->name('dashboard');
    Route::get('/pos', [DashboardController::class, 'pos'])
        ->middleware('role:owner,cashier')->name('dashboard.pos');
    Route::get('/kds', [DashboardController::class, 'kds'])
        ->middleware('role:owner,cashier,kitchen')->name('dashboard.kds');
    Route::get('/waiter', [DashboardController::class, 'waiter'])
        ->middleware('role:owner,waiter')->name('dashboard.waiter');
    Route::get('/tables', [DashboardController::class, 'tables'])
        ->middleware('role:owner')->name('dashboard.tables');
    Route::get('/products', [DashboardController::class, 'products'])
        ->middleware('role:owner')->name('dashboard.products');
    Route::get('/reports', [DashboardController::class, 'reports'])
        ->middleware('role:owner')->name('dashboard.reports');
    Route::get('/users', [DashboardController::class, 'users'])
        ->middleware('role:owner')->name('dashboard.users');
});

// Authenticated Internal APIs (Session + CSRF)
Route::middleware(['auth', 'throttle:api'])->prefix('api')->group(function () {
    // Dashboard Summary
    Route::get('/dashboard', [OrderController::class, 'dashboardData'])->middleware('role:owner');

    // Orders
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/by-idempotency/{key}', [OrderController::class, 'findByIdempotency'])->middleware('role:owner,cashier');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('role:owner,cashier');
    Route::post('/orders/{order}/rollback', [OrderController::class, 'rollback'])->middleware('role:owner,cashier');
    Route::patch('/orders/{order}', [OrderController::class, 'updateStatus']);

    // Cashier Shifts (Cashflow Tracking)
    Route::get('/shifts', [CashierShiftController::class, 'index'])->middleware('role:owner');
    Route::get('/shifts/current', [CashierShiftController::class, 'current'])->middleware('role:owner,cashier');
    Route::post('/shifts/open', [CashierShiftController::class, 'open'])->middleware('role:owner,cashier');
    Route::post('/shifts/close', [CashierShiftController::class, 'close'])->middleware('role:owner,cashier');

    // Tables
    Route::get('/tables', [TableController::class, 'index']);
    Route::post('/tables', [TableController::class, 'store'])->middleware('role:owner');
    Route::patch('/tables/{table}/status', [TableController::class, 'updateStatus'])->middleware('role:owner,cashier,waiter');
    Route::post('/tables/{table}/clear-call', [TableController::class, 'clearCall'])->middleware('role:owner,cashier,waiter');
    Route::delete('/tables/{table}', [TableController::class, 'destroy'])->middleware('role:owner');

    // Products & Categories
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store'])->middleware('role:owner');
    Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('role:owner');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('role:owner');
    Route::post('/products/upload', [ProductController::class, 'uploadImage'])->middleware('role:owner');

    Route::post('/categories', [ProductController::class, 'storeCategory'])->middleware('role:owner');
    Route::put('/categories/{category}', [ProductController::class, 'updateCategory'])->middleware('role:owner');
    Route::delete('/categories/{category}', [ProductController::class, 'destroyCategory'])->middleware('role:owner');

    // Reports & Expenses
    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:owner');
    Route::post('/expenses', [ReportController::class, 'storeExpense'])->middleware('role:owner');
    Route::delete('/expenses/{expense}', [ReportController::class, 'destroyExpense'])->middleware('role:owner');

    // Users
    Route::get('/users', [UserController::class, 'index'])->middleware('role:owner');
    Route::post('/users', [UserController::class, 'store'])->middleware('role:owner');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('role:owner');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('role:owner');
});
