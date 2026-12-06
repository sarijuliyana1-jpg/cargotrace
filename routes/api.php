<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use Illuminate\Support\Facades\Route;

// Public
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);
});

// Authenticated (Laravel Sanctum bearer token)
Route::middleware(['auth:sanctum', 'throttle:120,1'])->name('api.')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'user']);
    Route::get('/dashboard', DashboardApiController::class);

    Route::apiResource('shipments', ShipmentApiController::class);
    Route::get('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentApiController::class, 'addTracking']);
    Route::post('/shipments/{shipment}/status', [ShipmentApiController::class, 'changeStatus']);

    Route::get('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'store']);
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update']);

    Route::get('/carriers', [CarrierApiController::class, 'index']);
    Route::post('/carriers', [CarrierApiController::class, 'store']);
    Route::get('/locations', [LocationApiController::class, 'index']);
    Route::post('/locations', [LocationApiController::class, 'store']);
});
