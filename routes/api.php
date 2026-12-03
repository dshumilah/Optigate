<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AccessController;

/*
|--------------------------------------------------------------------------
| Internal API Routes - OptiGate
|--------------------------------------------------------------------------
|
| Direct mapping per Section 11 of the implementation guide.
|
*/

Route::get('/portal/public-config', [\App\Http\Controllers\LandingController::class, 'getPublicConfig']);

Route::prefix('access')->group(function () {
    Route::get('/settings', [AccessController::class, 'getSettings']);
    Route::put('/settings', [AccessController::class, 'updateSettings']);
    Route::post('/test-connection', [AccessController::class, 'testConnection']);
    Route::post('/sync', [AccessController::class, 'runSync']);
    Route::get('/persons/{id}/status', [AccessController::class, 'getPersonStatus']);
    Route::post('/overrides', [AccessController::class, 'createOverride']);
    Route::post('/overrides/{id}/approve', [AccessController::class, 'approveOverride']);
    Route::get('/transactions', [AccessController::class, 'getTransactions']);
    Route::get('/audit', [AccessController::class, 'getAudit']);
});
