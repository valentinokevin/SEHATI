<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\PendingController;
Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['service'=>'SEHATI','status'=>'ok','scope'=>'bootstrap-only','simulated'=>true]));
    // No human token can perform writes until a scoped technical principal is implemented.
    Route::middleware(['auth:sanctum','throttle:60,1'])->group(function () {
        Route::post('/iot/measurements', PendingController::class);
        Route::post('/sync/events', PendingController::class);
    });
});
