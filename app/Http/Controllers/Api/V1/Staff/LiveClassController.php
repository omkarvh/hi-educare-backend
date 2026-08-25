<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Models\LiveClassAttendance;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\JitsiService;
use App\Services\Meeting\MeetingManager;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Live classes for the staff app.
 *
 * Every provider decision is delegated to MeetingManager so this stays in step
 * with the web panel: the set of allowed providers comes from the school's own
 * catalogue, and joining goes through the provider's join context rather than
 * assuming a URL shape.
 */
class LiveClassController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $staff = $request->user()->staff;

        $query = LiveClass::with(['schoolClass', 'section', 'subject', 'staff.user']);

        // manage_all sees the whole school; everyone else sees only their own
        // classes, matching the scoping the web controller applies per-action.
        if (!$this->canManageAll($request->user()) && $staff) {
            $query->where('staff_id', $staff->id);
        }

        // Split on when the class *ends*, not when it starts — a class that
        // began ten minutes ago is still running, and filing it under "past"
        // hides the Start button exactly when the teacher needs it. Matches how
        // the parent API segregates.
        $all = (clone $query)->orderBy('start_time')->get();

        [$past, $upcoming] = $all->partition(function ($c) {
            if ($c->status === 'ended') {
                return true;
            }
            if ($c->start_time === null) {
                return false;
            }

            return $c->start_time->copy()->addMinutes((int) $c->duration_minutes)->isPast();
        });

        $upcoming = $upcoming->sortBy('start_time')->values()->map(fn($c) => $this->present($c));
        $past = $past->sortByDesc('start_time')->take(30)->values()->map(fn($c) => $this->present($c));

        return response()->json([
            'data' => [
                'upcoming' => $upcoming->values(),
                'past'     => $past->values(),
            ],
        ]);
    }

    /**
     * Everything the schedule form needs: the class list, the cascade sources,
     * and the providers this school actually has enabled.
     */
    public function formData(Request $request): JsonResponse
    {
        $school = $request->user()->school;
        $classId = $request->query('school_class_id');

        // Without this the form offered every class and section in the school to
        // any teacher — and store() never checked, so a live class could be
        // scheduled into someone else's section. `manage_all` still sees all.
        $classesQuery = SchoolClass::orderedByLevel();
        $sectionsQuery = $classId
            ? Section::where('school_class_id', $classId)->orderBy('name')
            : null;

        $staff = $this->scopedStaff($request);
        if ($staff) {
            $classesQuery->whereIn('id', $staff->getRelatedClassIds());
            $sectionsQuery?->whereIn('id', $staff->getRelatedSectionIds());
        }

        return response()->json([
            'data' => [
                'classes' => $classesQuery->get(['id', 'name']),
                'sections' => $sectionsQuery ? $sectionsQuery->get(['id', 'name']) : [],
                'subjects' => $classId
                    ? Subject::whereHas('schoolClasses', fn($q) => $q->where('school_class_id', $classId))
                        ->orderBy('name')->get(['id', 'name'])
                    : [],
                // Catalogue-driven: never hardcode jitsi/zoom in the client.
                'providers' => app(MeetingManager::class)->optionsForSchool($school),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $school = $request->user()->school;
        $staff = $request->user()->staff;
        $manager = app(MeetingManager::class);
        $allowedProviders = array_column($manager->optionsForSchool($school), 'key');

        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'staff_id' => 'nullable|exists:staff,id',
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'duration_minutes' => 'required|integer|min:1',
            'provider' => ['required', Rule::in($allowedProviders)],
            'meeting_link' => 'nullable|required_if:provider,external_link|url',
            'description' => 'nullable|string',
            'recurrence' => 'nullable|in:none,daily,weekly',
            'recurrence_end_date' => 'nullable|required_if:recurrence,daily,weekly|date|after:start_time',
        ]);

        // A teacher always schedules as themselves. Only manage_all may hand a
        // class to another staff member, so the app never has to send staff_id.
        if (!$this->canManageAll($request->user()) || empty($validated['staff_id'])) {
            if (!$staff) {
                return response()->json(['message' => 'No staff profile is linked to your account.'], 422);
            }
            $validated['staff_id'] = $staff->id;
        }

        // The form only offers the teacher's own sections; enforce it here too so
        // a hand-crafted request cannot schedule into another teacher's section.
        if ($scoped = $this->scopedStaff($request)) {
            if (!$scoped->getRelatedSectionIds()->contains((int) $validated['section_id'])) {
                return response()->json([
                    'message' => 'You can only schedule live classes for your own sections.',
                ], 403);
            }
        }

        $validated['school_id'] = $school->id;
        $validated['status'] = 'scheduled';

        $recurrence = $validated['recurrence'] ?? 'none';
        $provider = $manager->forSchool($school, $validated['provider']);

        // Mirrors the web controller: if the provider API fails part-way through
        // a series we cancel the remote meetings and delete the local rows, so a
        // class never survives without a meeting behind it.
        $created = [];
        try {
            if ($recurrence === 'none') {
                $liveClass = LiveClass::create($validated);
                $created[] = $liveClass;
                $provider->provision($liveClass);
            } else {
                $seriesId = (string) Str::uuid();
                $startTime = Carbon::parse($validated['start_time']);
                $endTime = Carbon::parse($validated['recurrence_end_date'])->endOfDay();

                while ($startTime->lessThanOrEqualTo($endTime)) {
                    $instance = $validated;
                    $instance['start_time'] = $startTime->toDateTimeString();
                    $instance['series_id'] = $seriesId;

                    $liveClass = LiveClass::create($instance);
                    $created[] = $liveClass;
                    $provider->provision($liveClass);

                    $recurrence === 'daily' ? $startTime->addDay() : $startTime->addWeek();
                }
            }
        } catch (\Throwable $e) {
            foreach ($created as $c) {
                try {
                    $provider->cancelMeeting($c);
                } catch (\Throwable $ignored) {
                }
                $c->delete();
            }

            return response()->json([
                'message' => 'Could not create the meeting with the selected provider: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => count($created) > 1
                ? count($created) . ' live classes scheduled.'
                : 'Live class scheduled.',
            'data' => $this->present($created[0]->fresh(['schoolClass', 'section', 'subject', 'staff.user'])),
        ], 201);
    }

    public function update(Request $request, LiveClass $liveClass): JsonResponse
    {
        $this->authorizeOwnerOrManageAll($request, $liveClass);

        $school = $request->user()->school;
        $manager = app(MeetingManager::class);
        $allowedProviders = array_column($manager->optionsForSchool($school), 'key');

        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'title' => 'required|string|max:255',
            'start_time' => 'required|date',
            'duration_minutes' => 'required|integer|min:1',
            'provider' => ['required', Rule::in($allowedProviders)],
            'meeting_link' => 'nullable|required_if:provider,external_link|url',
            'description' => 'nullable|string',
        ]);

        $liveClass->update($validated);

        try {
            $manager->forSchool($school, $liveClass->provider)->provision($liveClass);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'The class was saved but the meeting could not be updated with the provider: ' . $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Live class updated.',
            'data' => $this->present($liveClass->fresh(['schoolClass', 'section', 'subject', 'staff.user'])),
        ]);
    }

    public function destroy(Request $request, LiveClass $liveClass): JsonResponse
    {
        $this->authorizeOwnerOrManageAll($request, $liveClass);

        try {
            app(MeetingManager::class)
                ->forSchool($liveClass->school, $liveClass->provider)
                ->cancelMeeting($liveClass);
        } catch (\Throwable $ignored) {
        }

        $liveClass->delete();

        return response()->json(['message' => 'Live class deleted.']);
    }

    /**
     * Mark the class live and hand back how the host should join.
     *
     * The response carries `join_mode` so the app knows whether to embed the
     * room or hand off to an external app — it must not infer that from the URL.
     */
    public function start(Request $request, LiveClass $liveClass): JsonResponse
    {
        $this->authorizeOwnerOrManageAll($request, $liveClass);

        if ($liveClass->provider === 'jitsi' && empty($liveClass->room_name)) {
            $liveClass->room_name = app(JitsiService::class)->generateRoomName($liveClass);
        }

        $liveClass->update([
            'status' => 'live',
            'room_name' => $liveClass->room_name,
            'actual_start_time' => $liveClass->actual_start_time ?: now(),
        ]);

        $context = app(MeetingManager::class)
            ->forSchool($liveClass->school, $liveClass->provider)
            ->hostJoinContext($liveClass, $request->user());

        $mode = $context['mode'] ?? 'embed';

        // Embed providers (Jitsi) return no `url` — the web panel answers them
        // by redirecting to its own room route, which needs a web session and
        // would hit a login wall from the app. Build the directly-joinable room
        // URL instead, the same fix the parent API carries.
        $url = $context['url'] ?? '';
        if ($url === '' && $mode === 'embed' && !empty($context['embed']['room_name'])) {
            $embed = $context['embed'];
            $url = 'https://' . $embed['domain'] . '/' . $embed['room_name'];

            // The JWT is what grants moderator rights on a private Jitsi server;
            // without it the teacher joins their own class as a plain guest.
            if (!empty($embed['jwt'])) {
                $url .= '?jwt=' . $embed['jwt'];
            }
        }

        if ($url === '') {
            return response()->json([
                'message' => 'This class has no meeting link configured. Edit it and add one.',
            ], 422);
        }

        return response()->json([
            'message' => 'Live class started.',
            'data' => [
                'join_mode' => $mode,
                'join_url'  => $url,
                'provider'  => $liveClass->provider,
                'room_name' => $liveClass->room_name,
                // Handed through so an in-app Jitsi surface can use the domain,
                // room and JWT directly rather than re-parsing the URL.
                'embed'     => $context['embed'] ?? null,
            ],
        ]);
    }

    public function end(Request $request, LiveClass $liveClass): JsonResponse
    {
        $this->authorizeOwnerOrManageAll($request, $liveClass);

        $now = now();
        $liveClass->update(['status' => 'ended', 'actual_end_time' => $now]);

        // Close any attendance rows still open, same as the web panel, so the
        // duration totals stay correct when a teacher ends from the app.
        $open = LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->whereNull('left_at')
            ->get();

        foreach ($open as $attendance) {
            $duration = max(0, (int) $attendance->joined_at->diffInMinutes($now));
            $attendance->update([
                'left_at' => $now,
                'duration_minutes' => $attendance->duration_minutes + $duration,
            ]);
        }

        return response()->json(['message' => 'Live class ended and attendance updated.']);
    }

    private function canManageAll($user): bool
    {
        return $user->can('live_class.manage_all') || $user->can('study.live_class.manage');
    }

    /**
     * The staff record whose class/section scope should constrain this request,
     * or null when the user may act school-wide.
     */
    private function scopedStaff(Request $request): ?\App\Models\Staff
    {
        $user = $request->user();

        if ($this->canManageAll($user) || $user->isSchoolAdmin()) {
            return null;
        }

        return $user->staff;
    }

    private function authorizeOwnerOrManageAll(Request $request, LiveClass $liveClass): void
    {
        $staff = $request->user()->staff;

        if ($staff && $liveClass->staff_id === $staff->id) {
            return;
        }

        if ($this->canManageAll($request->user())) {
            return;
        }

        abort(403, 'You can only manage your own live classes.');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(LiveClass $c): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'description' => $c->description,
            'class_name' => optional($c->schoolClass)->name,
            'section_name' => optional($c->section)->name,
            'subject_name' => optional($c->subject)->name,
            'teacher_name' => optional(optional($c->staff)->user)->name,
            'school_class_id' => $c->school_class_id,
            'section_id' => $c->section_id,
            'subject_id' => $c->subject_id,
            'staff_id' => $c->staff_id,
            'provider' => $c->provider,
            'status' => $c->status,
            'start_time' => optional($c->start_time)->toIso8601String(),
            'duration_minutes' => $c->duration_minutes,
            'meeting_link' => $c->meeting_link,
            'recording_link' => $c->recording_link,
            'series_id' => $c->series_id,
            'is_recurring' => !empty($c->series_id),
        ];
    }
}
