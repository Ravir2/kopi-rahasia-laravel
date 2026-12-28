<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PaymentProofFileController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

// Server-to-server Midtrans webhook (CSRF excluded in bootstrap/app.php, verified via SHA-512 signature)
Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('webhooks.midtrans');

// Public Landing & Catalog
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/menu', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/menu/{product:slug}', [CatalogController::class, 'show'])->name('products.show');

// Guest Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Active Users
Route::middleware(['auth', 'active'])->group(function (): void {
    // Private payment proof viewer (authorized by PaymentProofPolicy)
    Route::get('/payment-proofs/{paymentProof}/file', [PaymentProofFileController::class, 'show'])
        ->name('payment-proofs.file');

    // Profile (shared by customer & admin)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Customer Home / Shopping Flow
    Route::middleware('role:customer')->group(function (): void {
        Route::get('/home', [CatalogController::class, 'index'])->name('home');

        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{productId}', [CartController::class, 'destroy'])->name('cart.destroy');
        Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('checkout.store');

        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/payment', [CustomerOrderController::class, 'payment'])->name('orders.payment');
        Route::post('/orders/{order}/midtrans/snap', [CustomerOrderController::class, 'regenerateMidtransSnap'])
            ->middleware('throttle:10,1')
            ->name('orders.midtrans.snap');
        Route::post('/orders/{order}/midtrans/refresh', [CustomerOrderController::class, 'refreshMidtransStatus'])
            ->middleware('throttle:15,1')
            ->name('orders.midtrans.refresh');
        Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])
            ->middleware('throttle:15,1')
            ->name('orders.cancel');
    });

    // Admin Panel
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Products
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::patch('products/{product}/toggle', [AdminProductController::class, 'toggleActive'])
            ->name('products.toggle');

        // Orders
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('orders/{order}/mark-paid', [AdminOrderController::class, 'markPaid'])->name('orders.mark-paid');
        Route::post('orders/{order}/midtrans/refresh', [AdminOrderController::class, 'refreshMidtransStatus'])->name('orders.midtrans.refresh');

        // Payment History (read-only; Midtrans updates via webhook/API only)
        Route::get('payments', [PaymentVerificationController::class, 'index'])->name('payments.index');

        // Reports & Exports
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

        // Users
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
        Route::patch('users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');

        // Settings
        Route::get('settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [AdminSettingController::class, 'update'])->name('settings.update');

        // Activity Logs
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});
