<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InsurerController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PolicyController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/mfa/setup', [MfaController::class, 'setup'])->name('mfa.setup');
    Route::post('/mfa/setup', [MfaController::class, 'confirm']);
    Route::get('/mfa', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/mfa', [MfaController::class, 'verify'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active', 'mfa'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/clients', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/clients/nouveau', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/clients', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/clients/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/clients/{customer}/biens', [CustomerController::class, 'storeAsset'])->name('customers.assets.store');

    Route::get('/ordres', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/clients/{customer}/ordres/nouveau', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/clients/{customer}/ordres', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/ordres/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/ordres/{order}/transition', [OrderController::class, 'transition'])->name('orders.transition');
    Route::post('/ordres/{order}/police', [PolicyController::class, 'storeForOrder'])->name('orders.policy.store');

    Route::get('/polices/{policy}', [PolicyController::class, 'show'])->name('policies.show');
    Route::get('/polices/{policy}/factures/nouvelle', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/polices/{policy}/factures', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/factures/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/factures/{invoice}/emettre', [InvoiceController::class, 'issue'])->name('invoices.issue');
    Route::post('/factures/{invoice}/avoir', [InvoiceController::class, 'credit'])->name('invoices.credit');

    Route::get('/compagnies', [InsurerController::class, 'index'])->name('insurers.index');
    Route::post('/compagnies', [InsurerController::class, 'store'])->name('insurers.store');

    Route::get('/controle/audit', [AuditController::class, 'index'])->name('audit.index');
});
