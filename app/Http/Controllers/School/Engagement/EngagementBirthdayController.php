<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Engagement;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\EngagementGreetingRun;
use App\Models\EngagementSetting;
use App\Models\Staff;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Birthday Manager: upcoming student + staff birthdays (today / next 7 days /
 * this month) with the auto-send status pulled from engagement_greeting_runs,
 * plus a recent run log.
 */
class EngagementBirthdayController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = auth()->user()->school_id;
        $school = auth()->user()->school;
        $tz = $school->timezone ?: config('app.timezone', 'UTC');
        $today = Carbon::today($tz);

        $window = in_array($request->get('window'), ['today', 'week', 'month'], true)
            ? $request->get('window')
            : 'week';

        // Months to scan: this month always; the week window can spill into next.
        $months = $window === 'month'
            ? [$today->month]
            : array_values(array_unique([$today->month, $today->copy()->addDays(7)->month]));

        // Who was already greeted today (for the "sent" badge).
        $sentToday = EngagementGreetingRun::where('school_id', $schoolId)
            ->where('kind', EngagementGreetingRun::KIND_BIRTHDAY)
            ->whereDate('run_date', $today->toDateString())
            ->where('status', 'sent')
            ->get()
            ->keyBy(fn ($r) => $r->subject_type . '.' . $r->subject_id);

        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNotNull('date_of_birth')
            ->whereIn(DB::raw('MONTH(date_of_birth)'), $months)
            ->get();

        $staff = Staff::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNotNull('date_of_birth')
            ->whereIn(DB::raw('MONTH(date_of_birth)'), $months)
            ->with('user')
            ->get();

        $people = collect();
        foreach ($students as $s) {
            $people->push($this->entry('student', $s->id, $s->full_name, $this->classLabel($s), $s->date_of_birth, $today, $sentToday));
        }
        foreach ($staff as $st) {
            $name = $st->user?->name ?: trim(($st->user->first_name ?? '') . ' ' . ($st->user->last_name ?? '')) ?: 'Staff';
            $people->push($this->entry('staff', $st->id, $name, (string) ($st->designation ?? 'Staff'), $st->date_of_birth, $today, $sentToday));
        }

        $filtered = $people
            ->filter(function ($p) use ($window) {
                return $window === 'today' ? $p['days'] === 0
                    : ($window === 'week' ? $p['days'] >= 0 && $p['days'] <= 7 : true);
            })
            ->sortBy('days')
            ->values();

        // Window counts for the tabs.
        $counts = [
            'today' => $people->where('days', 0)->count(),
            'week'  => $people->filter(fn ($p) => $p['days'] >= 0 && $p['days'] <= 7)->count(),
            'month' => $people->count(),
        ];

        $runs = EngagementGreetingRun::where('school_id', $schoolId)
            ->latest()->limit(30)->get();

        // Birthday designs for the per-student quick "Card" action, plus the
        // configured default so the primary click goes straight to it.
        $birthdayDesigns = Certificate::where('category', 'birthday_card')->orderBy('name')->get(['id', 'name']);
        $defaultBirthdayId = optional(EngagementSetting::where('school_id', $schoolId)->first())
            ->birthday_student_certificate_id;

        return view('school.engagement.birthdays.index', compact(
            'filtered', 'window', 'counts', 'runs', 'today', 'birthdayDesigns', 'defaultBirthdayId'
        ));
    }

    private function entry(string $type, int $id, string $name, string $sub, $dob, Carbon $today, $sentToday): array
    {
        $dobC = Carbon::parse($dob);
        $next = $dobC->copy()->year($today->year);
        if ($next->lt($today)) {
            $next->addYear();
        }
        $days = (int) $today->diffInDays($next);

        return [
            'type'    => $type,
            'id'      => $id,
            'name'    => $name,
            'sub'     => $sub,
            'date'    => $next,
            'days'    => $days,
            'age'     => $dobC->diffInYears($next),
            'sent'    => $sentToday->has($type . '.' . $id),
        ];
    }

    private function classLabel(Student $s): string
    {
        $session = $s->currentSession ?? null;

        return trim(($session->schoolClass->name ?? '') . ' ' . ($session->section->name ?? '')) ?: 'Student';
    }
}
