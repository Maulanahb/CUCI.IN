<?php

use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

// API Publik untuk Pelacakan Nota Cucian (Anti-Enumerasi + Rate Limit 10/menit)
Route::prefix('v1')->group(function () {
    Route::get(
        '/track/{transaction_code}',
        [TrackingController::class, 'show']
    )->middleware('throttle:lookup')->name('api.tracking.show');
});
