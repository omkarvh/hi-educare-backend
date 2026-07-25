<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BroadcastLog;
use Illuminate\Http\Request;

class BroadcastTrackingController extends Controller
{
    public function trackOpen($broadcastId, $userId)
    {
        BroadcastLog::where('broadcast_id', $broadcastId)
            ->where('user_id', $userId)
            ->where('channel', 'mail')
            ->update([
                'status' => 'opened',
                'opened_at' => now()
            ]);

        // Return a 1x1 transparent GIF
        $pixel = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        return response($pixel, 200)
            ->header('Content-Type', 'image/gif')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
