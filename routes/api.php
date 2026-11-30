<?php

use App\Http\Controllers\Api\V1Controller;
use Illuminate\Support\Facades\Route;

// API for accounting and other systems. Every call carries "Authorization: Bearer <key>"; keys are made under System > Integrations.
Route::prefix('v1')->middleware(['api.key', 'throttle:integrations'])->group(function () {
    Route::get('/ping', [V1Controller::class, 'ping']);
    Route::get('/suppliers', [V1Controller::class, 'suppliers']);
    Route::get('/purchase-orders', [V1Controller::class, 'orders']);
    Route::get('/purchase-orders/{number}', [V1Controller::class, 'order']);
    Route::get('/receipts', [V1Controller::class, 'receipts']);
    Route::get('/invoices', [V1Controller::class, 'invoices']);
    Route::get('/invoices/{number}', [V1Controller::class, 'invoice']);
    Route::get('/master-data', [V1Controller::class, 'masters']);

    Route::middleware('api.key:write')->group(function () {
        Route::post('/invoices/{number}/paid', [V1Controller::class, 'paid']);
        Route::post('/{type}/{id}/synced', [V1Controller::class, 'synced'])->whereIn('type', ['suppliers', 'purchase-orders', 'invoices']);
    });
});
