<?php

use App\Http\Controllers\Api\V1\Biometric\IclockController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ZKTeco / eSSL "iclock" ADMS push protocol
|--------------------------------------------------------------------------
|
| These live at HOST ROOT (no /api/v1 prefix) because that is where the
| firmware posts — a ZK/eSSL device configured with "Server Address = your
| domain, Server Port = 80/443" hits exactly /iclock/cdata and /iclock/getrequest.
|
| Registered WITHOUT the `web` group, so there is NO CSRF token requirement
| (devices can't carry one) and no session. Auth is by device serial (SN)
| inside the controller. Throttled to absorb a looping/rogue device.
|
*/

Route::prefix('iclock')->middleware('throttle:300,1')->group(function () {
    // Handshake / options request.
    Route::get('/cdata', [IclockController::class, 'handshake']);
    // Data upload: ATTLOG (punches), OPERLOG (users + fingerprints), etc.
    Route::post('/cdata', [IclockController::class, 'receive']);
    // Command channel: device polls for queued commands.
    Route::get('/getrequest', [IclockController::class, 'getRequest']);
    // Command ACK.
    Route::post('/devicecmd', [IclockController::class, 'deviceCommand']);
});
