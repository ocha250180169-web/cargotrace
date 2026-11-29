<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\CarrierLocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'user']);

    Route::apiResource('shipments', ShipmentApiController::class)->names([
        'index' => 'api.shipments.index',
        'store' => 'api.shipments.store',
        'show' => 'api.shipments.show',
        'update' => 'api.shipments.update',
        'destroy' => 'api.shipments.destroy',
    ]);
    Route::get('/shipments/{shipment}/tracking', [TrackingApiController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [TrackingApiController::class, 'store']);
    Route::get('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'store']);
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update']);

    Route::get('/external/geocode', [ExternalApiController::class, 'geocode']);
    Route::get('/external/weather', [ExternalApiController::class, 'weather']);
    Route::get('/carriers', [CarrierLocationApiController::class, 'carriers']);
    Route::post('/carriers', [CarrierLocationApiController::class, 'carriers']);
    Route::get('/locations', [CarrierLocationApiController::class, 'locations']);
    Route::post('/locations', [CarrierLocationApiController::class, 'locations']);
});
