<?php

declare(strict_types=1);

namespace App\Services\ErpMap;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\FeeType;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\TransportRoute;
use App\Models\User;

/**
 * Live setup state for the ERP Navigator's School Journey strip.
 *
 * Mirrors App\Support\SchoolSettingsHubStatus: steps declare `required`
 * sentinels in config/erp_map.php, every sentinel is resolved here, and any
 * failure to read a table or relation is treated as "not done" rather than
 * throwing. A broken check must never cost the user the page.
 *
 * EVERY CHECK IS A CHEAP `EXISTS`, never a count or an aggregate. The strip
 * answers "has this been started at all", which is the only question a setup
 * indicator can answer honestly — "you have 12 students" says nothing about
 * whether admissions are done, and pretending otherwise invites a progress bar
 * that lies.
 *
 * All eleven models carry BelongsToSchool, so the global SchoolScope already
 * limits these queries to the signed-in user's school; no explicit school_id
 * filter is added, precisely so this cannot drift from the trait's behaviour.
 * (This runs in a web request with an authenticated user — the scope needs one.
 * Do not call it from a queued job.)
 */
class JourneyStatus
{
    /**
     * The journey steps that apply to this school, each with its live state.
     *
     * @param  \App\Models\School|null  $school
     * @return array{steps: list<array>, done: int, total: int, percent: int, next: array|null}
     */
    public function forSchool($school): array
    {
        $steps = [];

        foreach ((array) config('erp_map.journey', []) as $index => $step) {
            $moduleKey = $step['module'] ?? null;

            // Gate on the SCHOOL's entitlement, not the viewer's role: a school
            // without Transport must not be shown an unfinished Transport step.
            if ($moduleKey && !$this->moduleEnabled($school, $moduleKey)) {
                continue;
            }

            // A step whose destination no longer exists would render a dead
            // button, so drop it and let erp:map-doctor report the stale route.
            if (!\Illuminate\Support\Facades\Route::has($step['route'] ?? '')) {
                continue;
            }

            $done = true;
            foreach ((array) ($step['required'] ?? []) as $sentinel) {
                if (!$this->check($sentinel, $school)) {
                    $done = false;
                    break;
                }
            }

            $steps[] = [
                'key' => $step['key'],
                'label' => $step['label'],
                'caption' => $step['caption'] ?? null,
                'icon' => $step['icon'] ?? 'fas fa-circle',
                'cta' => $step['cta'] ?? 'Open',
                'url' => route($step['route']),
                'done' => $done,
                'number' => 0, // filled below, after gating, so numbering has no gaps
            ];
        }

        // Number AFTER filtering: a school without Transport should see 1..10,
        // not 1..9 with an 11 on the end.
        foreach ($steps as $i => $step) {
            $steps[$i]['number'] = $i + 1;
        }

        $total = count($steps);
        $doneCount = count(array_filter($steps, fn ($s) => $s['done']));

        // The first unfinished step — what the strip should nudge toward.
        $next = null;
        foreach ($steps as $step) {
            if (!$step['done']) {
                $next = $step;
                break;
            }
        }

        return [
            'steps' => $steps,
            'done' => $doneCount,
            'total' => $total,
            'percent' => $total ? (int) round($doneCount / $total * 100) : 100,
            'next' => $next,
        ];
    }

    /** School::isModuleEnabled is the single rule for core/plan/restricted/disabled. */
    private function moduleEnabled($school, string $moduleKey): bool
    {
        try {
            return (bool) $school?->isModuleEnabled($moduleKey);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Every sentinel this class knows how to resolve.
     *
     * Exposed so `erp:map-doctor` can report a journey step naming a sentinel
     * that was never implemented. Without this the step would silently read
     * "not done" forever — the check would look like a school that never
     * finished setup rather than like a typo, which is precisely the kind of
     * quiet drift the doctor command exists to catch.
     *
     * @return list<string>
     */
    public function knownSentinels(): array
    {
        return array_keys($this->sentinelMap(null));
    }

    /**
     * Sentinel => resolver. THE one source of truth: check() resolves through
     * this map and knownSentinels() reads its keys, so the two can never
     * disagree about what exists.
     *
     * Building the map does not run the closures, so a null school is safe here.
     *
     * @return array<string, callable(): bool>
     */
    private function sentinelMap($school): array
    {
        return [
            '@school_profile'   => fn () => filled($school->name) && filled($school->address),
            '@academic_session' => fn () => AcademicSession::query()->exists(),
            '@classes'          => fn () => SchoolClass::query()->exists(),
            '@subjects'         => fn () => Subject::query()->exists(),
            '@staff'            => fn () => Staff::query()->exists(),
            '@students'         => fn () => Student::query()->exists(),
            '@timetable'        => fn () => Timetable::query()->exists(),
            '@attendance'       => fn () => StudentAttendance::query()->exists(),
            '@fee_structure'    => fn () => FeeType::query()->exists(),
            '@exams'            => fn () => Exam::query()->exists(),
            '@notices'          => fn () => Notice::query()->exists(),
            '@transport_routes' => fn () => TransportRoute::query()->exists(),
            '@parent_logins'    => fn () => User::query()->where('user_type', 'parent')->exists(),
        ];
    }

    /**
     * Resolve one sentinel. Any failure reads as "not done" — same defensive
     * contract as SchoolSettingsHubStatus::check().
     */
    private function check(string $sentinel, $school): bool
    {
        if (!$school) {
            return false;
        }

        $resolver = $this->sentinelMap($school)[$sentinel] ?? null;

        if (!$resolver) {
            return false;
        }

        try {
            return (bool) $resolver();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
