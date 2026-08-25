<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\PeriodSet;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Support\Timetable\Days;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    /**
     * Resolve the current academic session id for the authenticated user's school.
     * The timetable is scoped to this session so each year keeps its own grid.
     */
    private function currentSessionId($user): ?int
    {
        return optional($user->school)->currentSession()?->id;
    }

    /**
     * Ids of teaching slots whose wall-clock time overlaps the given range.
     * Two periods conflict when start < otherEnd AND end > otherStart.
     * Always includes the slot itself (it overlaps its own time).
     */
    private function overlappingSlotIds($start, $end): array
    {
        return TimeSlot::where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    /**
     * Find a clashing entry in ANOTHER section for the same session/day where the period
     * overlaps in wall-clock time and the given teacher (or room) is already booked.
     */
    private function findConflict(int $sessionId, string $day, array $overlapSlotIds, int $excludeSectionId, string $column, $value)
    {
        if (empty($overlapSlotIds) || empty($value)) {
            return null;
        }

        return Timetable::where('academic_session_id', $sessionId)
            ->where('day_of_week', $day)
            ->where('section_id', '!=', $excludeSectionId)
            ->whereIn('time_slot_id', $overlapSlotIds)
            ->where($column, $value)
            ->with('section.schoolClass', 'teacher.user')
            ->first();
    }

    /**
     * Display the timetable creation/editing interface.
     * For teachers, this view is restricted to their assigned classes.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedSection = null;
        $timetable = [];
        $sessionId = $this->currentSessionId($user);

        // Start building the query for the "Class" dropdown
        $classesQuery = SchoolClass::with('sections')->orderedByLevel();

        // === RESTRICTION LOGIC FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            // Use the helper method from the Staff model to get the teacher's assigned classes
            $teacherClassIds = $user->staff->getAllottedClassIds();

            // Filter the class dropdown to only show the teacher's classes
            $classesQuery->whereIn('id', $teacherClassIds);
        }
        // === END OF RESTRICTION LOGIC ===

        $classes = $classesQuery->get();

        $teachers = Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))->with('user')->get();
        $subjects = collect(); // Default to empty if no section selected
        $electiveGroups = collect();
        $sectionSubjectStaff = collect();
        // Rows shown in the grid — resolved to the selected section's shift below.
        // (When no section is selected the grid isn't rendered, so this stays empty.)
        $timeSlots = collect();
        $periodSet = null;
        $days = Days::all();

        // If a section has been selected from the dropdowns
        if ($request->filled('section_id')) {
            $selectedSection = Section::findOrFail($request->section_id);

            // === SECURITY CHECK FOR TEACHERS ===
            // Verify that the teacher is authorized to view this specific section's timetable.
            // This prevents them from changing the URL to see other sections.
            if ($user->user_type === 'teacher' && $user->staff) {
                $teacherSectionIds = $user->staff->getAllottedSectionIds();
                if (!$teacherSectionIds->contains($selectedSection->id)) {
                    // If the selected section is not in the teacher's list, deny access.
                    abort(403, 'You are not authorized to view the timetable for this section.');
                }
            }
            // === END OF SECURITY CHECK ===

            // The period set (shift) this section follows — its slots are the grid's rows.
            $periodSet = PeriodSet::forSection($selectedSection);
            $timeSlots = PeriodSet::slotQueryForSection($selectedSection)->get();

            // Fetch the timetable entries for the authorized section, scoped to the current
            // session, grouped per cell — a cell may hold multiple parallel elective rows.
            $timetable = Timetable::where('section_id', $selectedSection->id)
                ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
                ->get()
                ->groupBy(fn($item) => $item->day_of_week . '-' . $item->time_slot_id);

            // Regular-subject options (all subjects mapped to this section's class).
            $subjects = $selectedSection->schoolClass->subjects()->get();

            // Elective groups available to this class, keyed by group name.
            $electiveGroups = Subject::elective()
                ->whereHas('schoolClasses', fn($q) => $q->where('school_class_id', $selectedSection->school_class_id))
                ->orderBy('elective_group_name')
                ->orderBy('name')
                ->get()
                ->groupBy('elective_group_name');

            // Default teacher per subject for this section (from Assign Teacher) so elective
            // rows pre-fill the teacher of record instead of forcing manual re-entry.
            $sectionSubjectStaff = DB::table('section_subject_staff')
                ->where('section_id', $selectedSection->id)
                ->get()
                ->groupBy('subject_id')
                ->map(fn($rows) => $rows->pluck('staff_id')->all());
        }

        return view('school.academics.timetable.index', compact(
            'classes',
            'selectedSection',
            'timetable',
            'teachers',
            'subjects',
            'electiveGroups',
            'sectionSubjectStaff',
            'timeSlots',
            'periodSet',
            'days'
        ));
    }

    /**
     * Store the updated timetable for a section.
     * For teachers, this action is restricted to their assigned sections.
     */
    public function store(Request $request)
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'timetable' => 'required|array'
        ]);

        $user = Auth::user();
        $sectionId = $request->section_id;
        $sessionId = $this->currentSessionId($user);

        if (!$sessionId) {
            return redirect()->back()->with('error', 'No active academic session is set. Please mark a session as current before editing the timetable.');
        }

        $section = Section::findOrFail($sectionId);

        // === SECURITY CHECK FOR TEACHERS ===
        // Before saving, verify the teacher has permission to modify this section's timetable.
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($sectionId)) {
                // If the section is not in the teacher's list, deny the save operation.
                abort(403, 'You are not authorized to save the timetable for this section.');
            }
        }
        // === END OF SECURITY CHECK ===

        // Reference sets used to reject stale / cross-tenant ids in the posted payload.
        $validSubjectIds = $section->schoolClass->subjects()->pluck('subjects.id')->map(fn($id) => (int) $id)->all();
        $validTeacherIds = Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))->pluck('id')->map(fn($id) => (int) $id)->all();

        // Teaching slots of THIS section's shift, keyed by id, plus a precomputed map of
        // overlapping-slot ids per slot (used for true wall-clock conflict detection rather
        // than exact slot-id matching). Scoping to the section's period set keeps the
        // iteration to the exact cells the builder rendered.
        $periodSet = PeriodSet::forSection($section);
        $slots = TimeSlot::teaching()
            ->when($periodSet, fn($q) => $q->where('period_set_id', $periodSet->id))
            ->get();
        $slotById = $slots->keyBy('id');
        $overlapBySlot = [];
        foreach ($slots as $s) {
            $overlapBySlot[$s->id] = $slots
                ->filter(fn($o) => $o->start_time < $s->end_time && $o->end_time > $s->start_time)
                ->pluck('id')->map(fn($id) => (int) $id)->all();
        }

        // Elective subjects of this class, grouped by group name — only subjects belonging to
        // the chosen group are accepted for an elective cell.
        $electiveSubjectsByGroup = Subject::elective()
            ->whereHas('schoolClasses', fn($q) => $q->where('school_class_id', $section->school_class_id))
            ->get()
            ->groupBy('elective_group_name')
            ->map(fn($subjects) => $subjects->pluck('id')->map(fn($id) => (int) $id)->all());

        // Optional per-teacher load rules (null = unlimited).
        $maxPerDay = optional($user->school)->timetable_max_periods_per_day;
        $maxConsec = optional($user->school)->timetable_max_consecutive_periods;

        // Slot ordering (by start time) for consecutive-period detection.
        $orderedSlotIds = $slots->sortBy('start_time')->pluck('id')->map(fn($id) => (int) $id)->values()->all();
        $slotIndex = [];
        foreach ($orderedSlotIds as $i => $sid) {
            $slotIndex[$sid] = $i;
        }

        // Seed a per-teacher tally from OTHER sections (this section is being rebuilt) so load
        // rules account for a teacher's whole day across the school.
        $dayCount = [];   // [staff_id][day] => count
        $slotSet = [];    // [staff_id][day] => [slotIndex => true]
        if ($maxPerDay || $maxConsec) {
            foreach (Timetable::where('academic_session_id', $sessionId)->where('section_id', '!=', $sectionId)->get(['staff_id', 'day_of_week', 'time_slot_id']) as $oe) {
                $dayCount[$oe->staff_id][$oe->day_of_week] = ($dayCount[$oe->staff_id][$oe->day_of_week] ?? 0) + 1;
                if (isset($slotIndex[$oe->time_slot_id])) {
                    $slotSet[$oe->staff_id][$oe->day_of_week][$slotIndex[$oe->time_slot_id]] = true;
                }
            }
        }

        // Partial-success save: good cells commit, conflicting/over-limit cells are skipped and
        // reported (a single problem no longer discards every other edit on the page).
        $savedCount = 0;
        $skipped = [];

        try {
            DB::transaction(function () use ($request, $user, $sectionId, $sessionId, $validSubjectIds, $validTeacherIds, $slotById, $overlapBySlot, $electiveSubjectsByGroup, $orderedSlotIds, $slotIndex, $maxPerDay, $maxConsec, &$savedCount, &$skipped, &$dayCount, &$slotSet) {
                // Iterate in (day, slot-order) so consecutive-period tallies build up correctly.
                foreach (Days::all() as $day) {
                    foreach ($orderedSlotIds as $timeSlotId) {
                        $data = $request->timetable[$day][$timeSlotId] ?? null;
                        if (!is_array($data)) {
                            continue; // cell not submitted
                        }
                        $slot = $slotById->get($timeSlotId);
                        if (!$slot) {
                            continue;
                        }

                        // Build the desired set of rows for this cell. A cell is either a single
                        // regular subject, or an elective block of parallel subjects.
                        $rows = [];
                        $mode = $data['mode'] ?? 'regular';

                        if ($mode === 'elective' && !empty($data['elective_group'])) {
                            $group = $data['elective_group'];
                            $allowedSubjectIds = $electiveSubjectsByGroup[$group] ?? [];

                            foreach (($data['electives'] ?? []) as $subjectId => $e) {
                                $subjectId = (int) $subjectId;
                                $staffId = (int) ($e['staff_id'] ?? 0);
                                if (empty($e['enabled']) || !$staffId) {
                                    continue;
                                }
                                // Subject must belong to the chosen group; teacher must be valid.
                                if (!in_array($subjectId, $allowedSubjectIds, true) || !in_array($staffId, $validTeacherIds, true)) {
                                    continue;
                                }
                                $rows[] = [
                                    'subject_id' => $subjectId,
                                    'staff_id' => $staffId,
                                    'room_number' => $e['room_number'] ?? null,
                                    'elective_group_name' => $group,
                                ];
                            }
                        } elseif (!empty($data['subject_id']) && !empty($data['staff_id'])) {
                            $subjectId = (int) $data['subject_id'];
                            $staffId = (int) $data['staff_id'];
                            if (in_array($subjectId, $validSubjectIds, true) && in_array($staffId, $validTeacherIds, true)) {
                                $rows[] = [
                                    'subject_id' => $subjectId,
                                    'staff_id' => $staffId,
                                    'room_number' => $data['room_number'] ?? null,
                                    'elective_group_name' => null,
                                ];
                            }
                        }

                        $cellLabel = "$day · {$slot->name}";

                        // An empty cell is always allowed — clear it and move on.
                        if (empty($rows)) {
                            Timetable::where('school_id', $user->school_id)
                                ->where('section_id', $sectionId)
                                ->where('academic_session_id', $sessionId)
                                ->where('day_of_week', $day)
                                ->where('time_slot_id', $timeSlotId)
                                ->delete();
                            continue;
                        }

                        // Validate BEFORE touching the DB so a conflicting cell keeps its prior state.
                        $cellError = $this->validateCell($rows, $sessionId, $day, $overlapBySlot[$timeSlotId] ?? [$timeSlotId], $sectionId);

                        if ($cellError) {
                            $skipped[] = "$cellLabel — $cellError";
                            continue; // leave the existing cell untouched
                        }

                        // Load rules: would committing this cell push a teacher over the
                        // per-day or consecutive-period limit (counting all sections)?
                        if ($maxPerDay || $maxConsec) {
                            $loadError = null;
                            foreach ($rows as $r) {
                                $sid = $r['staff_id'];
                                if ($maxPerDay && (($dayCount[$sid][$day] ?? 0) + 1) > $maxPerDay) {
                                    $loadError = "would put a teacher over {$maxPerDay} periods on $day";
                                    break;
                                }
                                if ($maxConsec && isset($slotIndex[$timeSlotId])) {
                                    $set = $slotSet[$sid][$day] ?? [];
                                    $set[$slotIndex[$timeSlotId]] = true;
                                    if ($this->maxConsecutiveRun(array_keys($set)) > $maxConsec) {
                                        $loadError = "would give a teacher more than {$maxConsec} consecutive periods on $day";
                                        break;
                                    }
                                }
                            }
                            if ($loadError) {
                                $skipped[] = "$cellLabel — $loadError";
                                continue;
                            }
                        }

                        // Cell is clean: rebuild it (delete-then-insert handles 0..n parallel rows).
                        Timetable::where('school_id', $user->school_id)
                            ->where('section_id', $sectionId)
                            ->where('academic_session_id', $sessionId)
                            ->where('day_of_week', $day)
                            ->where('time_slot_id', $timeSlotId)
                            ->delete();

                        foreach ($rows as $r) {
                            Timetable::create([
                                'school_id' => $user->school_id,
                                'section_id' => $sectionId,
                                'academic_session_id' => $sessionId,
                                'day_of_week' => $day,
                                'time_slot_id' => $timeSlotId,
                                'subject_id' => $r['subject_id'],
                                'staff_id' => $r['staff_id'],
                                'room_number' => $r['room_number'],
                                'elective_group_name' => $r['elective_group_name'],
                            ]);
                            $savedCount++;

                            // Keep the running tally in step so later cells see this teacher's load.
                            $dayCount[$r['staff_id']][$day] = ($dayCount[$r['staff_id']][$day] ?? 0) + 1;
                            if (isset($slotIndex[$timeSlotId])) {
                                $slotSet[$r['staff_id']][$day][$slotIndex[$timeSlotId]] = true;
                            }
                        }
                    }
                }
            }); // End Transaction
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Could not save timetable: ' . $e->getMessage());
        }

        $response = redirect()->back()->with('success', "Timetable saved — {$savedCount} period " . ($savedCount === 1 ? 'entry' : 'entries') . ' updated.');
        if (!empty($skipped)) {
            $response->with('warning', 'Some periods were skipped: ' . implode('  |  ', $skipped));
        }
        return $response;
    }

    /** Longest run of consecutive slot indices (e.g. [0,1,2,4] => 3). */
    private function maxConsecutiveRun(array $indices): int
    {
        sort($indices);
        $best = 0;
        $run = 0;
        $prev = null;
        foreach ($indices as $i) {
            $run = ($prev !== null && $i === $prev + 1) ? $run + 1 : 1;
            $best = max($best, $run);
            $prev = $i;
        }
        return $best;
    }

    /** Save the school's optional timetable load rules. */
    public function updateRules(Request $request)
    {
        $data = $request->validate([
            'timetable_max_periods_per_day' => 'nullable|integer|min:1|max:20',
            'timetable_max_consecutive_periods' => 'nullable|integer|min:1|max:20',
        ]);

        Auth::user()->school->update([
            'timetable_max_periods_per_day' => $data['timetable_max_periods_per_day'] ?: null,
            'timetable_max_consecutive_periods' => $data['timetable_max_consecutive_periods'] ?: null,
        ]);

        return redirect()->back()->with('success', 'Timetable load rules updated.');
    }

    /**
     * Validate a single cell's rows: in-cell duplicate teacher/room, then cross-section
     * wall-clock conflicts. Returns an error string, or null when the cell is clean.
     */
    private function validateCell(array $rows, int $sessionId, string $day, array $overlapSlotIds, int $sectionId): ?string
    {
        $seenStaff = [];
        $seenRooms = [];

        foreach ($rows as $r) {
            if (in_array($r['staff_id'], $seenStaff, true)) {
                return 'a teacher is assigned to two parallel subjects in the same period.';
            }
            $seenStaff[] = $r['staff_id'];

            if (!empty($r['room_number'])) {
                if (in_array($r['room_number'], $seenRooms, true)) {
                    return "room {$r['room_number']} is used by two parallel subjects in the same period.";
                }
                $seenRooms[] = $r['room_number'];
            }
        }

        foreach ($rows as $r) {
            $teacherConflict = $this->findConflict($sessionId, $day, $overlapSlotIds, $sectionId, 'staff_id', $r['staff_id']);
            if ($teacherConflict) {
                $teacherName = optional(optional($teacherConflict->teacher)->user)->full_name ?? 'That teacher';
                $conflictClass = $teacherConflict->section->schoolClass->name . ' (' . $teacherConflict->section->name . ')';
                return "$teacherName is already teaching $conflictClass at this time.";
            }

            if (!empty($r['room_number'])) {
                $roomConflict = $this->findConflict($sessionId, $day, $overlapSlotIds, $sectionId, 'room_number', $r['room_number']);
                if ($roomConflict) {
                    $conflictClass = $roomConflict->section->schoolClass->name . ' (' . $roomConflict->section->name . ')';
                    return "room {$r['room_number']} is already booked by $conflictClass at this time.";
                }
            }
        }

        return null;
    }

    /**
     * Live conflict check for the builder — returns whether a proposed teacher/room would
     * clash with another section at an overlapping time. Called via AJAX as the admin edits.
     */
    public function checkConflict(Request $request)
    {
        $data = $request->validate([
            'section_id' => 'required|exists:sections,id',
            'day' => 'required|string',
            'time_slot_id' => 'required|integer',
            'staff_id' => 'nullable|integer',
            'room_number' => 'nullable|string',
        ]);

        $user = Auth::user();
        $sessionId = $this->currentSessionId($user);
        $slot = TimeSlot::find($data['time_slot_id']);

        $result = ['teacher' => null, 'room' => null];
        if (!$sessionId || !$slot || !Days::isValid($data['day'])) {
            return response()->json($result);
        }

        $overlapSlotIds = $this->overlappingSlotIds($slot->start_time, $slot->end_time);

        if (!empty($data['staff_id'])) {
            $conflict = $this->findConflict($sessionId, $data['day'], $overlapSlotIds, (int) $data['section_id'], 'staff_id', (int) $data['staff_id']);
            if ($conflict) {
                $result['teacher'] = $conflict->section->schoolClass->name . ' (' . $conflict->section->name . ')';
            }
        }

        if (!empty($data['room_number'])) {
            $conflict = $this->findConflict($sessionId, $data['day'], $overlapSlotIds, (int) $data['section_id'], 'room_number', $data['room_number']);
            if ($conflict) {
                $result['room'] = $conflict->section->schoolClass->name . ' (' . $conflict->section->name . ')';
            }
        }

        return response()->json($result);
    }
}
