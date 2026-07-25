<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class RecordLoginEvent
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Login $event): void
    {
        try {
            $user = $event->user;

            \App\Models\LoginLog::create([
                'user_id'    => $user->id,
                'school_id'  => $user->school_id,
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
                'login_at'    => now(),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to record login log: ' . $e->getMessage());
        }
    }
}
