<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\StudyCenter;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Models\LiveClassAttendance;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Services\JitsiService;
use App\Services\Meeting\MeetingManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LiveClassController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request): View
    {
        // Recipe B: start_time window for the effective session (no session FK).
        $window = $this->sessionWindow($request);
        $showAll = $request->query('session') === 'all';

        // Split on when a class ENDS, not when it starts — otherwise a class
        // that began ten minutes ago drops into "past" while it is still
        // running, hiding its Start/Join controls from the teacher.
        $endedExpr = 'DATE_ADD(start_time, INTERVAL duration_minutes MINUTE) < ?';

        // LiveClass uses BelongsToSchool trait — auto-scoped
        $upcoming_classes = LiveClass::where('status', '!=', 'ended')
            ->whereRaw('DATE_ADD(start_time, INTERVAL duration_minutes MINUTE) >= ?', [now()])
            ->when($window, fn ($q) => $q->whereBetween('start_time', $window))
            ->with(['schoolClass', 'section', 'staff.user', 'subject', 'attendances'])
            ->orderBy('start_time', 'asc')
            ->get();

        $past_classes = LiveClass::where(function ($q) use ($endedExpr) {
                // Grouped so the orWhere cannot escape the BelongsToSchool scope.
                $q->where('status', 'ended')->orWhereRaw($endedExpr, [now()]);
            })
            ->when($window, fn ($q) => $q->whereBetween('start_time', $window))
            ->with(['schoolClass', 'section', 'staff.user', 'subject', 'attendances'])
            ->orderBy('start_time', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('school.study-center.live-classes.index', compact('upcoming_classes', 'past_classes', 'showAll'));
    }

    public function calendarEvents(Request $request): JsonResponse
    {
        $schoolId = auth()->user()->school_id;

        $classes = LiveClass::where('school_id', $schoolId)
            ->when($this->sessionWindow($request), fn ($q, $window) => $q->whereBetween('start_time', $window))
            ->with(['schoolClass', 'section', 'subject'])
            ->get();

        $events = $classes->map(function ($class) {
            $color = '#3b82f6'; // Blue for scheduled
            if ($class->isLive()) {
                $color = '#ef4444'; // Red for live
            } elseif ($class->isEnded()) {
                $color = '#6b7280'; // Gray for ended
            }

            return [
                'id' => $class->id,
                'title' => $class->title . ' (' . ($class->subject->name ?? 'N/A') . ')',
                'start' => $class->start_time->toIso8601String(),
                'end' => $class->start_time->copy()->addMinutes($class->duration_minutes)->toIso8601String(),
                'backgroundColor' => $color,
                'borderColor' => $color,
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'class_name' => ($class->schoolClass->name ?? '') . ' - ' . ($class->section->name ?? ''),
                    'duration' => $class->duration_minutes . ' min',
                    'status' => $class->status,
                    'room_url' => route('school.study-center.live-classes.room', $class),
                    'edit_url' => route('school.study-center.live-classes.edit', $class),
                ]
            ];
        });

        return response()->json($events);
    }

    public function create(Request $request): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $teachers = Staff::with('user')->get(); // Auto-scoped via BelongsToSchool trait
        $providerOptions = app(MeetingManager::class)->optionsForSchool(auth()->user()->school);

        // AJAX (slide-in drawer) → return just the form partial.
        if ($request->ajax()) {
            return view('school.study-center.live-classes._drawer_create', compact('classes', 'teachers', 'providerOptions'));
        }

        return view('school.study-center.live-classes.create', compact('classes', 'teachers', 'providerOptions'));
    }

    // Returns JSON to the slide-in drawer (which submits with Accept: json) and
    // a redirect to the full-page fallback — the union type is required, not
    // cosmetic: declaring only RedirectResponse makes every drawer submit 500.
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $school = auth()->user()->school;
        $manager = app(MeetingManager::class);
        $allowedProviders = array_column($manager->optionsForSchool($school), 'key');

        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'staff_id' => 'required|exists:staff,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'duration_minutes' => 'required|integer|min:1',
            'provider' => ['required', Rule::in($allowedProviders)],
            'meeting_link' => 'nullable|required_if:provider,external_link|url',
            'description' => 'nullable|string',
            'recurrence' => 'nullable|in:none,daily,weekly',
            'recurrence_end_date' => 'nullable|required_if:recurrence,daily,weekly|date|after:start_time',
        ]);

        $validated['school_id'] = $school->id;
        $validated['status'] = 'scheduled';

        $recurrence = $validated['recurrence'] ?? 'none';
        $provider = $manager->forSchool($school, $validated['provider']);

        // Provisioning can fail for API providers (e.g. Zoom auth/creation). Roll
        // back any rows we created so we never leave a class without a meeting.
        $created = [];
        try {
            if ($recurrence === 'none') {
                $liveClass = LiveClass::create($validated);
                $created[] = $liveClass;
                $provider->provision($liveClass);
            } else {
                $seriesId = (string) \Illuminate\Support\Str::uuid();
                $startTime = \Carbon\Carbon::parse($validated['start_time']);
                $endTime = \Carbon\Carbon::parse($validated['recurrence_end_date'])->endOfDay();

                while ($startTime->lessThanOrEqualTo($endTime)) {
                    $instanceData = $validated;
                    $instanceData['start_time'] = $startTime->toDateTimeString();
                    $instanceData['series_id'] = $seriesId;

                    $liveClass = LiveClass::create($instanceData);
                    $created[] = $liveClass;
                    $provider->provision($liveClass);

                    if ($recurrence === 'daily') {
                        $startTime->addDay();
                    } elseif ($recurrence === 'weekly') {
                        $startTime->addWeek();
                    }
                }
            }
        } catch (\Throwable $e) {
            foreach ($created as $c) {
                try { $provider->cancelMeeting($c); } catch (\Throwable $ignored) {}
                $c->delete();
            }

            $msg = 'Could not create the meeting with the selected provider: ' . $e->getMessage();
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => 'Live class scheduled successfully.']);
        }

        return redirect()->route('school.study-center.live-classes.index')->with('success', 'Live class scheduled successfully.');
    }

    public function edit(LiveClass $liveClass): View
    {
        $classes = SchoolClass::orderedByLevel()->get(); // Auto-scoped via BelongsToSchool trait
        $sections = Section::where('school_class_id', $liveClass->school_class_id)->get();
        $subjects = Subject::whereHas('schoolClasses', fn($q) => $q->where('school_class_id', $liveClass->school_class_id))->get();
        $teachers = Staff::with('user')->get(); // Auto-scoped via BelongsToSchool trait
        $providerOptions = app(MeetingManager::class)->optionsForSchool(auth()->user()->school);

        return view('school.study-center.live-classes.edit', compact('liveClass', 'classes', 'sections', 'subjects', 'teachers', 'providerOptions'));
    }

    public function update(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $school = auth()->user()->school;
        $manager = app(MeetingManager::class);
        $allowedProviders = array_column($manager->optionsForSchool($school), 'key');

        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'staff_id' => 'required|exists:staff,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'duration_minutes' => 'required|integer|min:1',
            'provider' => ['required', Rule::in($allowedProviders)],
            'meeting_link' => 'nullable|required_if:provider,external_link|url',
            'description' => 'nullable|string',
            'recording_link' => 'nullable|url',
        ]);

        $liveClass->update($validated);

        // Re-provision through the active provider (idempotent): Jitsi keeps its
        // room and restores the room-page link; external mirrors the pasted URL;
        // Zoom updates the remote meeting.
        try {
            $manager->forSchool($school, $liveClass->provider)->provision($liveClass);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'The class was saved but the meeting could not be updated with the provider: ' . $e->getMessage());
        }

        return redirect()->route('school.study-center.live-classes.index')->with('success', 'Live class updated successfully.');
    }

    public function destroy(LiveClass $liveClass): RedirectResponse
    {
        // Best-effort cancel of the remote meeting (Zoom, ...) before removing locally.
        try {
            app(MeetingManager::class)
                ->forSchool($liveClass->school, $liveClass->provider)
                ->cancelMeeting($liveClass);
        } catch (\Throwable $ignored) {
        }

        $liveClass->delete();
        return redirect()->route('school.study-center.live-classes.index')->with('success', 'Live class deleted successfully.');
    }

    /**
     * Start the classroom — provider-aware.
     */
    public function startClass(LiveClass $liveClass): RedirectResponse
    {
        $this->authorizeTeacherOrAdmin($liveClass);

        // Ensure a Jitsi room exists before we mark it live.
        if ($liveClass->provider === 'jitsi' && empty($liveClass->room_name)) {
            $liveClass->room_name = app(JitsiService::class)->generateRoomName($liveClass);
        }

        $liveClass->update([
            'status' => 'live',
            'room_name' => $liveClass->room_name,
            'actual_start_time' => $liveClass->actual_start_time ?: now(),
        ]);

        // Ask the provider how the host should join: Jitsi embeds (our room page),
        // Zoom → start_url, external → the configured link.
        $context = app(MeetingManager::class)
            ->forSchool($liveClass->school, $liveClass->provider)
            ->hostJoinContext($liveClass, auth()->user());

        if (($context['mode'] ?? 'embed') === 'embed') {
            return redirect()->route('school.study-center.live-classes.room', $liveClass);
        }

        $url = $context['url'] ?? '';
        return $url !== ''
            ? redirect()->away($url)
            : redirect()->route('school.study-center.live-classes.index')
                ->with('warning', 'This class has no meeting link configured. Please edit it and add one.');
    }

    /**
     * Render the Jitsi IFrame live class page.
     */
    public function room(LiveClass $liveClass): View|RedirectResponse
    {
        $user = auth()->user();

        $isModerator = false;
        $staff = Staff::where('user_id', $user->id)->first();
        if (($staff && $liveClass->staff_id === $staff->id)
            || $user->can('live_class.manage_all')
            || $user->can('study.live_class.manage')) {
            $isModerator = true;
        }

        // Resolve the provider (with the school's own credentials) and ask it how
        // to join — Jitsi returns embed config; external returns a redirect URL.
        $provider = app(\App\Services\Meeting\MeetingManager::class)
            ->forSchool($liveClass->school, $liveClass->provider);
        $context = $isModerator
            ? $provider->hostJoinContext($liveClass, $user)
            : $provider->attendeeJoinContext($liveClass, $user);

        if (($context['mode'] ?? 'embed') !== 'embed') {
            $url = $context['url'] ?? '';
            return $url !== ''
                ? redirect()->away($url)
                : redirect()->route('school.study-center.live-classes.index')
                    ->with('warning', 'No meeting link is configured for this class.');
        }

        $embed = $context['embed'] ?? [];
        $jwt = $embed['jwt'] ?? '';
        $domain = $embed['domain'] ?? config('services.jitsi.domain', 'meet.jit.si');

        return view('school.study-center.live-classes.room', compact('liveClass', 'jwt', 'domain', 'isModerator'));
    }

    /**
     * End the live class.
     */
    public function endClass(LiveClass $liveClass): RedirectResponse
    {
        $this->authorizeTeacherOrAdmin($liveClass);

        $now = now();
        $liveClass->update([
            'status' => 'ended',
            'actual_end_time' => $now,
        ]);

        $openAttendances = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->whereNull('left_at')
            ->get();

        foreach ($openAttendances as $attendance) {
            $leftAt = $now;
            $duration = max(0, (int) $attendance->joined_at->diffInMinutes($leftAt));
            $attendance->update([
                'left_at' => $leftAt,
                'duration_minutes' => $attendance->duration_minutes + $duration,
            ]);
        }

        return redirect()->route('school.study-center.live-classes.index')->with('success', 'Live class ended and attendance records updated.');
    }

    /**
     * AJAX endpoint to record join event.
     */
    public function recordJoin(Request $request, LiveClass $liveClass): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $student = $user->student;
        $staff = $user->staff;
        $userType = $staff ? 'staff' : ($student ? 'student' : 'unknown');

        $existing = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if ($existing) {
            return response()->json(['status' => 'already_joined', 'attendance' => $existing]);
        }

        $attendance = LiveClassAttendance::create([
            'live_class_id' => $liveClass->id,
            'user_id' => $user->id,
            'user_type' => $userType,
            'student_id' => $student?->id,
            'staff_id' => $staff?->id,
            'joined_at' => now(),
            'ip_address' => $request->ip(),
            'device_info' => $request->userAgent(),
            'school_id' => $liveClass->school_id,
        ]);

        $activeCount = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->whereNull('left_at')
            ->count();

        if ($activeCount > $liveClass->max_participants) {
            $liveClass->update(['max_participants' => $activeCount]);
        }

        return response()->json(['status' => 'joined', 'attendance' => $attendance]);
    }

    /**
     * AJAX endpoint to record leave event.
     */
    public function recordLeave(Request $request, LiveClass $liveClass): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $attendance = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->latest()
            ->first();

        if (!$attendance) {
            return response()->json(['error' => 'No active session found'], 404);
        }

        $leftAt = now();
        $duration = max(0, (int) $attendance->joined_at->diffInMinutes($leftAt));

        $attendance->update([
            'left_at' => $leftAt,
            'duration_minutes' => $attendance->duration_minutes + $duration,
        ]);

        return response()->json(['status' => 'left', 'attendance' => $attendance]);
    }

    /**
     * Render the attendance stats and logs list.
     */
    public function attendance(LiveClass $liveClass): View
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $students = Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($liveClass, $currentSessionId) {
            $q->where('school_class_id', $liveClass->school_class_id)
              ->where('section_id', $liveClass->section_id);
            if ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId);
            }
        })
        ->with('user')
        ->get();

        $attendances = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->with(['student.user', 'staff.user'])
            ->get()
            ->groupBy('user_id');

        $stats = [
            'total' => $students->count(),
            'present' => 0,
            'absent' => 0,
            'late' => 0,
            'left_early' => 0,
            'insufficient' => 0,
        ];

        $processedStudents = [];

        foreach ($students as $student) {
            $userLogs = $attendances->get($student->user_id);
            
            if (!$userLogs || $userLogs->isEmpty()) {
                $status = 'absent';
                $joinedAt = null;
                $leftAt = null;
                $duration = 0;
            } else {
                $joinedAt = $userLogs->min('joined_at');
                $leftAt = $userLogs->contains(fn($log) => is_null($log->left_at)) ? null : $userLogs->max('left_at');
                $duration = $userLogs->sum('duration_minutes');
                
                $tempAttendance = new LiveClassAttendance([
                    'joined_at' => $joinedAt,
                    'left_at' => $leftAt,
                    'duration_minutes' => $duration,
                ]);
                $tempAttendance->setRelation('liveClass', $liveClass);
                $status = $tempAttendance->status;
            }

            $stats[$status === 'partial' ? 'left_early' : $status]++;
            
            $processedStudents[] = [
                'student' => $student,
                'status' => $status,
                'joined_at' => $joinedAt,
                'left_at' => $leftAt,
                'duration' => $duration,
            ];
        }

        $attendedCount = $stats['total'] - $stats['absent'];
        $attendancePercentage = $stats['total'] > 0 ? round(($attendedCount / $stats['total']) * 100) : 0;

        return view('school.study-center.live-classes.attendance', compact(
            'liveClass',
            'processedStudents',
            'stats',
            'attendancePercentage'
        ));
    }

    /**
     * Export attendance details as CSV.
     */
    public function exportAttendance(LiveClass $liveClass)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $students = Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($liveClass, $currentSessionId) {
            $q->where('school_class_id', $liveClass->school_class_id)
              ->where('section_id', $liveClass->section_id);
            if ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId);
            }
        })
        ->with('user')
        ->get();

        $attendances = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->get()
            ->groupBy('user_id');

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="attendance_class_' . $liveClass->id . '.csv"',
        ];

        $callback = function () use ($students, $attendances, $liveClass) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, ['Roll No', 'Student Name', 'Email', 'Status', 'First Joined', 'Last Left', 'Total Duration (mins)', 'IP Address']);

            foreach ($students as $student) {
                $userLogs = $attendances->get($student->user_id);
                
                if (!$userLogs || $userLogs->isEmpty()) {
                    $status = 'absent';
                    $joinedAt = 'N/A';
                    $leftAt = 'N/A';
                    $duration = 0;
                    $ip = 'N/A';
                } else {
                    $joinedAt = $userLogs->min('joined_at')->format('Y-m-d H:i:s');
                    $left = $userLogs->max('left_at');
                    $leftAt = $left ? $left->format('Y-m-d H:i:s') : 'Still in Class';
                    $duration = $userLogs->sum('duration_minutes');
                    $ip = $userLogs->first()->ip_address ?? 'N/A';

                    $tempAttendance = new LiveClassAttendance([
                        'joined_at' => $userLogs->min('joined_at'),
                        'left_at' => $left,
                        'duration_minutes' => $duration,
                    ]);
                    $tempAttendance->setRelation('liveClass', $liveClass);
                    $status = $tempAttendance->status;
                }

                fputcsv($file, [
                    $student->roll_no ?? 'N/A',
                    $student->user->name,
                    $student->user->email ?? 'N/A',
                    ucfirst($status),
                    $joinedAt,
                    $leftAt,
                    $duration,
                    $ip
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Manually override or log student attendance.
     */
    public function manualAttendance(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'status' => 'required|in:present,absent',
        ]);

        $student = Student::findOrFail($validated['student_id']);

        if ($validated['status'] === 'present') {
            $classStart = $liveClass->actual_start_time ?? $liveClass->start_time;
            $classEnd = $liveClass->actual_end_time ?? $classStart->copy()->addMinutes((int)$liveClass->duration_minutes);
            $duration = (int) $classStart->diffInMinutes($classEnd);

            LiveClassAttendance::updateOrCreate(
                [
                    'live_class_id' => $liveClass->id,
                    'user_id' => $student->user_id,
                ],
                [
                    'user_type' => 'student',
                    'student_id' => $student->id,
                    'joined_at' => $classStart,
                    'left_at' => $classEnd,
                    'duration_minutes' => $duration,
                    'ip_address' => 'Manual Override',
                    'device_info' => 'Admin Action',
                    'school_id' => $liveClass->school_id,
                ]
            );
        } else {
            LiveClassAttendance::where('live_class_id', $liveClass->id)
                ->where('user_id', $student->user_id)
                ->delete();
        }

        return redirect()->back()->with('success', 'Attendance updated manually.');
    }

    /**
     * Get subjects for a specific class via AJAX.
     */
    public function getSubjectsByClass(SchoolClass $school_class): JsonResponse
    {
        $subjects = Subject::whereHas('schoolClasses', function ($query) use ($school_class) {
            $query->where('school_class_id', $school_class->id);
        })->get(['id', 'name', 'subject_code']);

        return response()->json($subjects);
    }

    /**
     * Helper to verify action is authorized by teacher of the class or admin.
     */
    protected function authorizeTeacherOrAdmin(LiveClass $liveClass): void
    {
        $user = auth()->user();
        
        $staff = Staff::where('user_id', $user->id)->first();
        if ($staff && $liveClass->staff_id === $staff->id) {
            return;
        }

        // Admins/coordinators with manage-all (or the legacy permission) may act on any class.
        if ($user->can('live_class.manage_all') || $user->can('study.live_class.manage')) {
            return;
        }

        abort(403, 'Unauthorized action.');
    }
}
