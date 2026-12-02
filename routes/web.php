<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BusinessAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceScanController;
use App\Http\Controllers\SalesRevenueController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'password.changed'])->group(function () {
    // Home is the Business Accounts page.
    Route::get('/', fn () => to_route('business-accounts.index'))->name('home');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('change-password', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('change-password', [PasswordChangeController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Business Accounts > Branches (read-only)
    Route::get('business-accounts', [BusinessAccountController::class, 'index'])
        ->name('business-accounts.index');
    Route::get('business-accounts/{businessAccount}/logo', [BusinessAccountController::class, 'logo'])
        ->name('business-accounts.logo');
    Route::get('business-accounts/{businessAccount}/branches', [BranchController::class, 'index'])
        ->name('business-accounts.branches.index');

    // Sales Revenue of one branch. A record must belong to the branch in the URL.
    Route::scopeBindings()->group(function () {
        Route::resource('branches.sales-revenue', SalesRevenueController::class);
    });

    // AI invoice scan (JSON). The scan never saves a sales revenue record.
    Route::post('branches/{branch}/sales-revenue/scan', [InvoiceScanController::class, 'store'])
        ->middleware('throttle:invoice-scan')
        ->name('branches.sales-revenue.scan');
    Route::get('invoice-scans/{invoiceScan}/image', [InvoiceScanController::class, 'image'])
        ->name('invoice-scans.image');
    Route::delete('invoice-scans/{invoiceScan}', [InvoiceScanController::class, 'destroy'])
        ->name('invoice-scans.destroy');

    // "Add Customer" modal (JSON)
    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
});
