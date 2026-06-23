<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:60,1', ResolveTenant::class, 'throttle:tenant-api'])->group(function (): void {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show'])->where('id', '[0-9]+');
    Route::post('/orders/{id}/assign', [OrderController::class, 'assign'])->where('id', '[0-9]+');
    Route::post('/orders/{id}/status', [OrderController::class, 'changeStatus'])->where('id', '[0-9]+');
});
