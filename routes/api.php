<?php

use App\Http\Controllers\Api\GpsTrackingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// This is where the GPS device will send its data
//Route::post('/track', [GpsTrackingController::class, 'store']);
// This is where the GPS device will send its data
Route::post('/track', [GpsTrackingController::class, 'store'])->name('api.track');

// --- AGENT API ROUTES REMOVED (Migrated to api_v1.php) ---

/*
 * CCTV media-server authorisation callback.
 *
 * Called by MediaMTX (server-to-server, no session) before it serves a stream,
 * so a leaked HLS URL dies with its short-lived token instead of working
 * forever. Guarded by a shared secret inside the controller, which fails CLOSED
 * when the secret is unset. See docs/cctv-module-plan.md for the MediaMTX side.
 */
Route::post('/cctv/stream-auth', \App\Http\Controllers\Api\Cctv\CctvStreamAuthController::class)
    ->name('api.cctv.stream_auth');