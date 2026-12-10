<?php

use App\Http\Controllers\Api\V1Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum', 'active', 'throttle:120,1'])->group(function () {
    Route::post('customers', [V1Controller::class, 'storeCustomer']);
    Route::get('customers/{customer}/portfolio', [V1Controller::class, 'portfolio']);

    Route::post('insurance-orders', [V1Controller::class, 'storeOrder']);
    Route::post('insurance-orders/{order}/transition', [V1Controller::class, 'transitionOrder']);
    // Alias de la spec : soumission (→ instruction) et visa (→ production autorisée).
    Route::post('insurance-orders/{order}/submit', [V1Controller::class, 'submitOrder']);
    Route::post('insurance-orders/{order}/approve', [V1Controller::class, 'approveOrder']);

    Route::get('audit/events', [V1Controller::class, 'auditEvents']);
});
