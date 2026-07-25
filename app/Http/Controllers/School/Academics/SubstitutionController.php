<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Models\TimetableSubstitution;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Substitution / cover management — assign a stand-in teacher for an absent teacher's
 * periods on a specific date, without mutating the underlying timetable.
 */
class SubstitutionController extends Controller
{
    private function currentSessionId(): ?int
    {
        return optional(Auth::user()->school)->currentSession()?->id;
    }

    private function teachers()
    {
        return Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))
            ->with('user')->get()
            ->sortBy(fn($s) => optional($s->user)->name)->values();
    }

    public function index(Request $request)
    {
        $sessionId = $this->currentSessionId();
        $teachers = $this->teachers();

        $date = $request->filled('date') ? $request->date : now()->toDateString();
        $weekday = Carbon::parse($date)->format('l'); // e.g. "Monday"
        $absentId = $request->staff_id;

        $periods = collect();
        $existing = collect();
        $absentTeacher = null;

        if ($absentId && $sessionId) {
            $absentTeacher = Staff::with('user')->findOrFail($absentId);

            $periods = Timetable::where('staff_id', $absentId)
                ->where('academic_session_id', $sessionId)
                ->where('day_of_week', $weekday)
                ->with(['subject', 'section.schoolClass', 'timeSlot'])
                ->get()
                ->filter(fn($p) => $p->timeSlot) // skip orphaned
                ->sortBy(fn($p) => $p->timeSlot->start_time)
                ->values();

            $existing = TimetableSubstitution::where('date', $date)
                ->whereIn('timetable_id', $periods->pluck('id'))
                ->with('substituteStaff.user')
                ->get()
                ->keyBy('timetable_id');
        }

        // Recent cover assignments (context panel).
        $recent = TimetableSubstitution::with(['originalStaff.user', 'substituteStaff.user', 'timetable.subject', 'timetable.section.schoolClass', 'timetable.timeSlot'])
            ->where('date', '>=', now()->subDays(7)->toDateString())
            ->orderByDesc('date')->orderByDesc('id')
            ->limit(25)->get();

        return view('school.academics.timetable.substitutions', compact(
            'teachers', 'date', 'weekday', 'absentId', 'absentTeacher', 'periods', 'existing', 'recent', 'sessionId'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'original_staff_id' => 'required|exists:staff,id',
            'assignments' => 'array',
        ]);

        $user = Auth::user();
        $sessionId = $this->currentSessionId();
        if (!$sessionId) {
            return back()->with('error', 'No active academic session is set.');
        }

        $date = $data['date'];
        $weekday = Carbon::parse($date)->format('l');
        $saved = 0;
        $cleared = 0;
        $skipped = [];

        $validTeacherIds = Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))->pluck('id')->all();

        DB::transaction(function () use ($request, $data, $user, $sessionId, $date, $weekday, $validTeacherIds, &$saved, &$cleared, &$skipped) {
            foreach (($request->assignments ?? []) as $timetableId => $substituteId) {
                $period = Timetable::where('academic_session_id', $sessionId)
                    ->where('staff_id', $data['original_staff_id'])
                    ->with('timeSlot', 'subject')
                    ->find($timetableId);

                if (!$period || !$period->timeSlot) {
                    continue; // not a real period of the absent teacher
                }

                // Empty selection clears any existing cover for this period/date.
                if (empty($substituteId)) {
                    $cleared += TimetableSubstitution::where('timetable_id', $timetableId)->where('date', $date)->delete();
                    continue;
                }

                $substituteId = (int) $substituteId;
                if (!in_array($substituteId, $validTeacherIds) || $substituteId == $data['original_staff_id']) {
                    $skipped[] = optional($period->subject)->name . ': invalid substitute.';
                    continue;
                }

                // Is the substitute free at this period's time on this date?
                $conflict = $this->substituteBusy($substituteId, $sessionId, $weekday, $date, $period->timeSlot, $timetableId);
                if ($conflict) {
                    $skipped[] = optional($period->subject)->name . ' (' . $period->timeSlot->name . '): substitute is ' . $conflict . '.';
                    continue;
                }

                TimetableSubstitution::updateOrCreate(
                    ['timetable_id' => $timetableId, 'date' => $date],
                    [
                        'school_id' => $user->school_id,
                        'academic_session_id' => $sessionId,
                        'original_staff_id' => $data['original_staff_id'],
                        'substitute_staff_id' => $substituteId,
                        'reason' => $request->reason,
                        'created_by' => $user->id,
                    ]
                );
                $saved++;
            }
        });

        $msg = "Cover saved — {$saved} assigned" . ($cleared ? ", {$cleared} cleared" : '') . '.';
        $resp = back()->with('success', $msg);
        if (!empty($skipped)) {
            $resp->with('warning', 'Some periods were skipped: ' . implode('  |  ', $skipped));
        }
        return $resp;
    }

    public function destroy(TimetableSubstitution $substitution)
    {
        $substitution->delete();
        return back()->with('success', 'Cover assignment removed.');
    }

    /**
     * Returns a reason string if the substitute is already occupied at this period's
     * wall-clock time on the given date (own class or another cover), else null.
     */
    private function substituteBusy(int $substituteId, int $sessionId, string $weekday, string $date, TimeSlot $slot, int $excludeTimetableId): ?string
    {
        $overlapSlotIds = TimeSlot::where('start_time', '<', $slot->end_time)
            ->where('end_time', '>', $slot->start_time)
            ->pluck('id')->all();

        // Their own scheduled class at an overlapping time.
        $ownClass = Timetable::where('staff_id', $substituteId)
            ->where('academic_session_id', $sessionId)
            ->where('day_of_week', $weekday)
            ->whereIn('time_slot_id', $overlapSlotIds)
            ->with('section.schoolClass')
            ->first();
        if ($ownClass) {
            return 'already teaching ' . optional(optional($ownClass->section)->schoolClass)->name . ' at this time';
        }

        // Another cover they're already assigned to on this date at an overlapping time.
        $otherCover = TimetableSubstitution::where('substitute_staff_id', $substituteId)
            ->where('date', $date)
            ->where('timetable_id', '!=', $excludeTimetableId)
            ->whereHas('timetable', fn($q) => $q->whereIn('time_slot_id', $overlapSlotIds))
            ->first();
        if ($otherCover) {
            return 'already covering another class at this time';
        }

        return null;
    }
}
