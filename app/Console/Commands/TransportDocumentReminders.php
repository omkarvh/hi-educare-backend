<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use App\Models\VehicleDocument;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Chase expiring vehicle paperwork (plan §4.7).
 *
 * Runs once a day per school, in that school's own timezone. The interesting
 * problem is not finding expiring documents — it is not becoming noise:
 *
 *  - one digest per school per day, not one push per document, so a fleet of
 *    twenty buses does not produce twenty notifications every morning;
 *  - `last_reminded_on` is the dedupe, so a document 30 days from expiry is not
 *    re-reported every single morning for a month;
 *  - an already-expired document is escalated daily anyway, because that one IS
 *    urgent and a bus is on the road illegally.
 */
class TransportDocumentReminders extends Command
{
    protected $signature = 'transport:document-reminders
                            {--school= : Limit to one school id}
                            {--dry-run : Report what would be sent, send nothing}';

    protected $description = 'Warn schools about vehicle documents that are expiring or expired';

    /** How often to repeat a warning for a document that has not yet lapsed. */
    private const REPEAT_EVERY_DAYS = 7;

    public function handle(FcmService $fcm): int
    {
        $schools = School::query()
            ->when($this->option('school'), fn ($q, $id) => $q->where('id', $id))
            ->get();

        foreach ($schools as $school) {
            try {
                $this->processSchool($school, $fcm);
            } catch (\Throwable $e) {
                // One school's bad data must never stop the sweep for the rest.
                Log::warning("[DocReminders] school {$school->id}: " . $e->getMessage());
                $this->error("School {$school->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    protected function processSchool(School $school, FcmService $fcm): void
    {
        $tz = $school->timezone ?: config('app.timezone');
        $today = now($tz)->startOfDay();

        $documents = VehicleDocument::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->with('vehicle:id,vehicle_number')
            ->needingAttention($today)
            ->get()
            ->filter(fn (VehicleDocument $d) => $this->isDue($d, $today));

        if ($documents->isEmpty()) {
            return;
        }

        $expired = $documents->filter(fn ($d) => $d->isExpired($today));
        $soon = $documents->reject(fn ($d) => $d->isExpired($today));

        $lines = $documents->take(6)->map(function (VehicleDocument $d) use ($today) {
            $days = $d->daysToExpiry($today);
            $bus = $d->vehicle?->vehicle_number ?? 'Bus';

            return $days < 0
                ? "{$bus} {$d->typeLabel()} EXPIRED " . abs($days) . 'd ago'
                : "{$bus} {$d->typeLabel()} in {$days}d";
        })->implode(' · ');

        $extra = $documents->count() > 6 ? ' (+' . ($documents->count() - 6) . ' more)' : '';

        $title = $expired->isNotEmpty()
            ? $expired->count() . ' vehicle document(s) EXPIRED'
            : $soon->count() . ' vehicle document(s) expiring soon';

        $this->line("[{$school->id}] {$title}: {$lines}{$extra}");

        if ($this->option('dry-run')) {
            return;
        }

        $this->notify($school, $fcm, $title, $lines . $extra);

        // Stamped only after a real send, so a dry run does not silence tomorrow's
        // genuine reminder.
        VehicleDocument::withoutGlobalScopes()
            ->whereIn('id', $documents->pluck('id'))
            ->update(['last_reminded_on' => $today->toDateString()]);
    }

    /**
     * Should this document be reported today?
     *
     * Expired: every day, it is urgent. Expiring: on the first day it enters
     * its window and then weekly, which is often enough to act on and rare
     * enough to still be read.
     */
    protected function isDue(VehicleDocument $document, \Carbon\CarbonInterface $today): bool
    {
        if ($document->isExpired($today)) {
            return $document->last_reminded_on?->toDateString() !== $today->toDateString();
        }

        if (! $document->last_reminded_on) {
            return true;
        }

        return $document->last_reminded_on->diffInDays($today) >= self::REPEAT_EVERY_DAYS;
    }

    protected function notify(School $school, FcmService $fcm, string $title, string $body): void
    {
        $recipients = User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where(fn ($q) => $q
                ->where('user_type', 'admin')
                ->orWhereHas('roles', fn ($r) => $r->whereHas('permissions',
                    fn ($p) => $p->whereIn('name', ['transport.manage', 'transport.trips.manage']))))
            ->get();

        foreach ($recipients as $user) {
            $fcm->sendToUser($user, $school->id, $title, $body, ['type' => 'vehicle_document']);
        }
    }
}
