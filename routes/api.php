<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\VanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderImportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes  (prefix: /api/v1 — set in bootstrap/app.php)
|--------------------------------------------------------------------------
*/

// Public auth routes (rate-limited: 10 attempts/minute per IP)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Protected auth routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',     [AuthController::class, 'me']);

    // ─── ORDERS (all authenticated users) ───────────────────────────────
    Route::post('/orders/pdf-parse',   [OrderController::class, 'pdfParse']);
    Route::post('/orders/pdf-confirm', [OrderController::class, 'pdfConfirm']);

    // ─── GENERAL ORDERS LIST & CREATION (full-access + driver + sales_rep, NOT worker) ─
    Route::middleware(['role:manager,inventory_manager,accountant,driver,sales_rep'])->group(function () {
        Route::get('/orders',           [OrderController::class, 'index']);
        Route::post('/orders',          [OrderController::class, 'store']);
    });
    
    // Order detail is accessible by all roles (internal policy checks visibility)
    Route::get('/orders/{order}',   [OrderController::class, 'show']);

    // ─── WORKER PREPARATION (worker + full_access) ──────────────────────
    Route::middleware(['role:worker,manager,inventory_manager,accountant'])->group(function () {
        Route::get('/worker/orders',                [WorkerController::class, 'orders']);
        Route::post('/worker/items/{item}/claim',   [WorkerController::class, 'claim']);
        Route::post('/worker/items/{item}/submit',  [WorkerController::class, 'submit']);
        Route::post('/worker/items/{item}/resolve', [WorkerController::class, 'resolve']);
    });

    // ─── DRIVER OPERATIONS (driver + sales_rep + full_access) ───────────
    Route::prefix('driver')->middleware(['role:driver,sales_rep,manager,inventory_manager,accountant'])->group(function () {
        Route::get('/orders',                 [DriverController::class, 'index']);
        Route::get('/orders/in-transit',      [DriverController::class, 'inTransit']);
        Route::get('/orders/{order}',         [DriverController::class, 'show']);
        Route::post('/items/{item}/review',   [DriverController::class, 'reviewItem']);
        Route::post('/items/{item}/resolve',  [DriverController::class, 'resolveDiscrepancy']);
        Route::post('/items/{item}/resolve-shortage', [DriverController::class, 'resolveShortage']);
        Route::post('/orders/{order}/dispatch',[DriverController::class, 'dispatchOrder']);
        Route::post('/orders/{order}/deliver',[DriverController::class, 'deliverOrder']);
        // Review lock
        Route::post('/orders/{order}/lock',      [DriverController::class, 'acquireLock']);
        Route::post('/orders/{order}/unlock',    [DriverController::class, 'releaseLock']);
        Route::post('/orders/{order}/heartbeat', [DriverController::class, 'heartbeat']);
    });

    // ─── MASTER DATA (read-only for all authenticated users) ────────────
    Route::get('/products',         [ProductController::class, 'index']);
    Route::get('/vans',             [VanController::class, 'index']);

    // Full-access order routes
    Route::middleware(['full_access'])->group(function () {
        Route::get('/dashboard/summary',              [DashboardController::class, 'summary']);
        Route::get('/dashboard/orders',               [DashboardController::class, 'orders']);
        Route::get('/dashboard/shortage-report',      [DashboardController::class, 'shortageReport']);
        Route::get('/dashboard/shortage-summary',     [DashboardController::class, 'shortageSummary']);
        Route::get('/dashboard/van-summary',          [DashboardController::class, 'vanSummary']);
        Route::get('/dashboard/orders-over-time',     [DashboardController::class, 'ordersOverTime']);
        Route::get('/dashboard/orders/{order}',       [DashboardController::class, 'show']);
        
        Route::post('/orders/import/preview',         [OrderImportController::class, 'preview']);
        Route::post('/orders/import/confirm',         [OrderImportController::class, 'confirm']);
        
        Route::put('/orders/{order}/approve',         [OrderController::class, 'approve']);
        Route::put('/orders/{order}/reject',          [OrderController::class, 'reject']);
    });

    // Full-access routes (manager, inventory_manager, accountant)
    Route::middleware(['full_access'])->group(function () {
        // Products (write)
        Route::post('/products',          [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update'])->withTrashed();
        Route::put('/products/{product}/restore', [ProductController::class, 'restore'])->withTrashed();
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->withTrashed();
        Route::delete('/products/{product}/force', [ProductController::class, 'forceDelete'])->withTrashed();

        // Vans (write)
        Route::post('/vans',        [VanController::class, 'store']);
        Route::put('/vans/{van}',   [VanController::class, 'update'])->withTrashed();
        Route::put('/vans/{van}/restore', [VanController::class, 'restore'])->withTrashed();
        Route::delete('/vans/{van}',[VanController::class, 'destroy'])->withTrashed();
        Route::delete('/vans/{van}/force', [VanController::class, 'forceDelete'])->withTrashed();

        // Users
        Route::get('/users',                   [UserController::class, 'index']);
        Route::post('/users',                  [UserController::class, 'store']);
        Route::put('/users/{user}',            [UserController::class, 'update']);
        Route::put('/users/{user}/activate',   [UserController::class, 'activate']);
        Route::put('/users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::delete('/users/{user}',         [UserController::class, 'destroy']);
    });
});

