<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\EngagementGreetingRun;
use App\Models\EngagementSetting;
use App\Models\FcmDeviceToken;
use App\Models\FestivalCalendarEntry;
use App\Models\School;
use App\Services\Engagement\EngagementGreetingService;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sends festival greeting cards on the day of each festival a school has opted
 * into. Runs hourly; each school fires only when "now" in its OWN timezone
 * matches its configured send_time (same per-school-time pattern as the daily
 * summary, which had the Carbon::today() server-tz bug).
 *
 * Phase 2 delivers the festival card as a wallet-free PUSH broadcast (with the
 * card as the notification image) to every active device in the school. Paid
 * SMS/WhatsApp festival blasts (wallet-gated) are a later increment.
 *
 * Idempotent via engagement_greeting_runs (school + festival + festival entry +
 * date is unique), so an hourly re-run never double-sends.
 */
class SendFestivalGreetings extends Command
{
    protected $signature = 'engagement:send-festival-greetings';
    protected $description = 'Send festival greeting cards (push) on each festival day, per school timezone.';

    public function handle(EngagementGreetingService $greetings, FcmService $fcm): int
    {
        $schools = School::where('status', 'active')->get();
        $totalFestivals = 0;

        foreach ($schools as $school) {
            $tz = $school->timezone ?: config('app.timezone', 'UTC');
            $now = Carbon::now($tz);
            $today = $now->copy()->startOfDay();

            $setting = EngagementSetting::where('school_id', $school->id)->first();
            if (!$setting || !$setting->festivals_enabled || !$setting->festival_certificate_id) {
                continue;
            }

            // Fire only in the configured hour (send_time is HH:MM, school tz).
            [$sendHour] = array_pad(explode(':', (string) $setting->send_time ?: '09:00'), 1, '09');
            if ((int) $sendHour !== (int) $now->format('G')) {
                continue;
            }

            $design = Certificate::where('school_id', $school->id)
                ->where('id', $setting->festival_certificate_id)
                ->where('category', 'festival_banner')
                ->first();
            if (!$design) {
                continue;
            }

            $festivals = FestivalCalendarEntry::forSchool($school->id)->active()->get()
                ->filter(fn (FestivalCalendarEntry $e) => $e->fallsOn($today));

            if ($festivals->isEmpty()) {
                continue;
            }

            foreach ($festivals as $festival) {
                $run = EngagementGreetingRun::firstOrCreate(
                    [
                        'school_id'    => $school->id,
                        'kind'         => EngagementGreetingRun::KIND_FESTIVAL,
                        'subject_type' => 'festival',
                        'subject_id'   => $festival->id,
                        'run_date'     => $today->toDateString(),
                    ],
                    ['status' => 'pending']
                );

                if (!$run->wasRecentlyCreated && $run->status === 'sent') {
                    continue;
                }

                try {
                    $card = $greetings->renderAndStore(
                        $design,
                        $greetings->festivalPlaceholders($school, $festival->name),
                        $school,
                        'festival_banner'
                    );

                    if (!$card) {
                        throw new \RuntimeException('card render failed');
                    }

                    $this->broadcastPush($fcm, $school->id, $festival->name, $school->name, $card['url']);

                    $run->generated_document_id = $card['doc']->id;
                    $run->channels_sent = ['push'];
                    $run->status = 'sent';
                    $run->error = null;
                    $run->save();
                    $totalFestivals++;
                    $this->info("Sent '{$festival->name}' greeting for {$school->name}.");
                } catch (\Throwable $e) {
                    Log::error("[Engagement] festival greeting failed ({$school->name}/{$festival->name}): " . $e->getMessage());
                    $run->status = 'failed';
                    $run->error = $e->getMessage();
                    $run->save();
                }
            }
        }

        $this->info("Dispatched {$totalFestivals} festival greeting(s).");

        return Command::SUCCESS;
    }

    /** Push the festival card image to every active device in the school. */
    private function broadcastPush(FcmService $fcm, int $schoolId, string $festival, string $schoolName, string $imageUrl): void
    {
        $title = "🎉 Happy {$festival}!";
        $body = "Warm wishes from {$schoolName}.";

        FcmDeviceToken::where('school_id', $schoolId)->active()
            ->pluck('token')
            ->chunk(200)
            ->each(function ($tokens) use ($fcm, $title, $body, $imageUrl, $festival) {
                $fcm->sendToTokens(
                    $tokens->all(),
                    $title,
                    $body,
                    ['type' => 'festival_greeting', 'festival' => $festival],
                    $imageUrl
                );
            });
    }
}
