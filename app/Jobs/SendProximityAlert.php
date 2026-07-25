<?php

namespace App\Jobs;

use App\Models\ProximityAlert;
use App\Models\Student;
use App\Models\School;
use App\Models\SchoolNotificationSetting;
use App\Models\NotificationType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendProximityAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 30;

    public function __construct(
        public int $proximityAlertId
    ) {}

    public function handle(): void
    {
        try {
            $alert = ProximityAlert::with(['student', 'routeStop', 'vehicle'])->find($this->proximityAlertId);
            if (!$alert) return;

            $student = $alert->student;
            $stop = $alert->routeStop;
            $vehicle = $alert->vehicle;

            // Get the school for this student
            $school = School::find($student->school_id);
            if (!$school) return;

            // Check if bus_proximity_alert is enabled for this school
            $notifType = NotificationType::where('name', 'bus_proximity_alert')->where('is_active', true)->first();
            if (!$notifType) return;

            $setting = SchoolNotificationSetting::where('school_id', $school->id)
                ->where('notification_type_id', $notifType->id)
                ->first();

            if (!$setting) return;

            // Resolve the recipient (parent account preferred, else the student's
            // own account) and dispatch through the standard channel stack. The
            // notification handles channel selection (per the matrix toggles),
            // template rendering, and the legacy fallback message.
            $notifiable = null;
            if ($student->parent && $student->parent->user) {
                $notifiable = $student->parent->user;
            } elseif ($student->user) {
                $notifiable = $student->user;
            }

            if ($notifiable) {
                $notifiable->notify(new \App\Notifications\BusProximityNotification($alert));
                Log::info("[PROXIMITY] Alert queued for student #{$student->id} at stop '{$stop->name}'");
            } else {
                Log::info("[PROXIMITY] No notifiable user for student #{$student->id}; alert skipped.");
            }

        } catch (\Exception $e) {
            Log::error('[PROXIMITY] SendProximityAlert failed: ' . $e->getMessage());
        }
    }
}
