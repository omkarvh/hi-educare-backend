<?php

use App\Http\Controllers\Api\GpsTrackingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// This is where the GPS device will send its data
//Route::post('/track', [GpsTrackingController::class, 'store']);
// This is where the GPS device will send its data
Route::post('/track', [GpsTrackingController::class, 'store'])->name('api.track');

// --- AGENT API ROUTES REMOVED (Migrated to api_v1.php) ---