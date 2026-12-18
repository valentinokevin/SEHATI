<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\MeasurementController;
use App\Http\Middleware\{AuthenticateTechnicalDevice, AuthorizeTechnicalRequest};
use App\Services\Auth\DeviceTokenService;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['service'=>'SEHATI','status'=>'ok','scope'=>'bootstrap-only','simulated'=>true]));
    // AuthenticateTechnicalDevice invokes Sanctum's actual bearer guard, without session fallback.
    Route::post('/iot/measurements', [App\Http\Controllers\Api\V1\MeasurementController::class, 'store'])->middleware([
        AuthenticateTechnicalDevice::class.':'.DeviceTokenService::MEASURE,
        AuthorizeTechnicalRequest::class.':measurement',
    ]);
    Route::post('/sync/events', [MeasurementController::class, 'sync'])->middleware([
        AuthenticateTechnicalDevice::class.':'.DeviceTokenService::SYNC,
        AuthorizeTechnicalRequest::class.':sync',
    ]);
});
