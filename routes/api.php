<?php

use App\Http\Controllers\Api\SensorApiController;
use Illuminate\Support\Facades\Route;

// File ini otomatis TANPA middleware CSRF (grup "api" bersifat stateless).
Route::post('/sensor-data', [SensorApiController::class, 'store'])->middleware('throttle:60,1');
Route::get('/dashboard-data', [SensorApiController::class, 'dashboard']);
