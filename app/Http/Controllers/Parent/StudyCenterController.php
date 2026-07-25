<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Models\Student;
use App\Models\StudyMaterial; // <-- Import StudyMaterial
use App\Models\Syllabus;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Classwork;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class StudyCenterController extends Controller
{
    public function index()
    {
        $student = Student::with('currentSession.schoolClass.subjects')->findOrFail(Session::get('active_student_id'));
        if (!$student->currentSession) {
            return redirect()->back()->with('error', 'No active session found for this student.');
        }
        $classId = $student->currentSession->school_class_id;

        // 1. Get all syllabus entries and their linked materials
        $syllabuses = Syllabus::where('school_class_id', $classId)
            ->whereNull('parent_id')
            ->with(['children.studyMaterials', 'studyMaterials', 'subject']) 
            ->orderBy('order')
            ->get();

        // 2. Get all subject IDs for the student's class
        $subjectIds = $student->currentSession->schoolClass->subjects->pluck('id');

        // 3. Get all study materials for those subjects that are NOT linked to a syllabus topic
        $generalMaterials = StudyMaterial::whereIn('subject_id', $subjectIds)
            ->whereNull('syllabus_id')
            ->with('subject') // Eager load the subject for grouping
            ->latest()
            ->get()
            ->groupBy('subject.name'); // Group them by subject name for a clean view
        
        return view('parent.study-center.index', compact('student', 'syllabuses', 'generalMaterials'));
    }

    // ... liveClasses() method remains the same ...
    public function liveClasses()
    {
        $student = Student::with('currentSession')->findOrFail(Session::get('active_student_id'));
        if (!$student->currentSession) {
            return redirect()->back()->with('error', 'No active session found for this student.');
        }
        $sectionId = $student->currentSession->section_id;

        // A class belongs in the archive once it has *ended*, not once it has
        // started. Splitting on start_time dropped an in-progress class into
        // "past", where the blade renders no Join button — so a parent opening
        // the page mid-class had no way in, even though the calendar view
        // (which keys off status) still offered one.
        $endedExpr = 'DATE_ADD(start_time, INTERVAL duration_minutes MINUTE) < ?';

        $upcoming_classes = LiveClass::where('section_id', $sectionId)
                                    ->where('status', '!=', 'ended')
                                    ->whereRaw(
                                        'DATE_ADD(start_time, INTERVAL duration_minutes MINUTE) >= ?',
                                        [now()]
                                    )
                                    ->with('staff.user', 'subject')
                                    ->orderBy('start_time', 'asc')
                                    ->get();

        $past_classes = LiveClass::where('section_id', $sectionId)
                                // Grouped so the orWhere cannot escape the
                                // BelongsToSchool scope and leak other schools.
                                ->where(function ($q) use ($endedExpr) {
                                    $q->where('status', 'ended')
                                      ->orWhereRaw($endedExpr, [now()]);
                                })
                                ->with('staff.user', 'subject')
                                ->orderBy('start_time', 'desc')
                                ->paginate(10);

        return view('parent.study-center.live_classes', compact('student', 'upcoming_classes', 'past_classes'));
    }
public function homework()
{
    $student = Student::with('currentSession')->findOrFail(Session::get('active_student_id'));
    if (!$student->currentSession) {
        return redirect()->back()->with('error', 'No active session found for this student.');
    }
    $sectionId = $student->currentSession->section_id;

    // --- FIX: Fetch the full submission objects, not just IDs ---
    $submissions = HomeworkSubmission::where('student_id', $student->id)
                                    ->with('evaluatedBy.user') // Eager load for performance
                                    ->get()
                                    ->keyBy('homework_id'); // Key by homework_id for easy lookup in the view

    $upcoming_homework = Homework::where('section_id', $sectionId)
                                ->where('due_date', '>=', now()->format('Y-m-d'))
                                ->get();
                                
    $past_homework = Homework::where('section_id', $sectionId)
                            ->where('due_date', '<', now()->format('Y-m-d'))
                            ->paginate(10);

    // Pass the new submissions collection to the view
    return view('parent.study-center.homework', compact('student', 'upcoming_homework', 'past_homework', 'submissions'));
}

    public function classwork(Request $request)
    {
        $student = Student::with('currentSession.schoolClass.subjects')->findOrFail(Session::get('active_student_id'));
        if (!$student->currentSession) {
            return redirect()->back()->with('error', 'No active session found for this student.');
        }

        $classId = $student->currentSession->school_class_id;
        $sectionId = $student->currentSession->section_id;

        $query = Classwork::with(['subject:id,name', 'staff.user:id,name'])
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->orderBy('date', 'desc');

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $classworks = $query->paginate(15);
        $subjects = $student->currentSession->schoolClass->subjects ?? collect();

        return view('parent.study-center.classwork', compact('student', 'classworks', 'subjects'));
    }

    // --- NEW METHOD to handle the submission ---
    public function submitHomework(Request $request, Homework $homework)
    {
        $student = Student::findOrFail(Session::get('active_student_id'));

        $request->validate([
            'submission_file' => 'required|file|mimes:pdf,doc,docx,jpg,png,zip|max:10240', // 10MB
            'description' => 'nullable|string|max:1000',
        ]);

        // Check if already submitted
        $existingSubmission = HomeworkSubmission::where('homework_id', $homework->id)
                                                ->where('student_id', $student->id)
                                                ->first();
        if ($existingSubmission) {
            return redirect()->back()->with('error', 'You have already submitted this homework.');
        }

        $filePath = $request->file('submission_file')->store("homework_submissions/{$student->id}", \App\Support\Media::diskFor('homework_submissions'));

        HomeworkSubmission::create([
            'homework_id' => $homework->id,
            'student_id' => $student->id,
            'file_path' => $filePath,
            'description' => $request->description,
            'submitted_at' => now(),
        ]);


        return redirect()->back()->with('success', 'Homework submitted successfully!');
    }

    public function room(LiveClass $liveClass)
    {
        $student = Student::with('currentSession')->findOrFail(Session::get('active_student_id'));
        if (!$student->currentSession) {
            return redirect()->back()->with('error', 'No active session found for this student.');
        }

        // Verify that this live class belongs to the student's section
        if ($liveClass->section_id !== $student->currentSession->section_id) {
            abort(403, 'Unauthorized access to this live class.');
        }

        // If the class is not live, redirect back with warning
        if (!$liveClass->isLive()) {
            return redirect()->back()->with('warning', 'This class is not live yet.');
        }

        $user = auth()->user();

        // Resolve the provider with the school's own credentials so parents land
        // on the same server/domain the teacher's room uses.
        $provider = app(\App\Services\Meeting\MeetingManager::class)
            ->forSchool($liveClass->school, $liveClass->provider);
        $context = $provider->attendeeJoinContext($liveClass, $user);

        if (($context['mode'] ?? 'embed') !== 'embed') {
            $url = $context['url'] ?? '';
            return $url !== ''
                ? redirect()->away($url)
                : redirect()->back()->with('warning', 'No meeting link is configured for this class.');
        }

        $embed = $context['embed'] ?? [];

        return view('parent.study-center.room', [
            'liveClass' => $liveClass,
            'domain' => $embed['domain'] ?? config('services.jitsi.domain', 'meet.jit.si'),
            'jwt' => $embed['jwt'] ?? '',
            'user' => $user
        ]);
    }

    public function recordJoin(Request $request, LiveClass $liveClass): \Illuminate\Http\JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $studentId = Session::get('active_student_id');
        if (!$studentId) {
            return response()->json(['error' => 'No active student session'], 400);
        }

        $existing = \App\Models\LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->where('student_id', $studentId)
            ->whereNull('left_at')
            ->first();

        if ($existing) {
            return response()->json(['status' => 'already_joined', 'attendance' => $existing]);
        }

        $attendance = \App\Models\LiveClassAttendance::create([
            'live_class_id' => $liveClass->id,
            'user_id' => $user->id,
            'user_type' => 'student',
            'student_id' => $studentId,
            'joined_at' => now(),
            'ip_address' => $request->ip(),
            'device_info' => $request->userAgent(),
            'school_id' => $liveClass->school_id,
        ]);

        $activeCount = \App\Models\LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->whereNull('left_at')
            ->count();

        if ($activeCount > $liveClass->max_participants) {
            $liveClass->update(['max_participants' => $activeCount]);
        }

        return response()->json(['status' => 'joined', 'attendance' => $attendance]);
    }

    public function recordLeave(Request $request, LiveClass $liveClass): \Illuminate\Http\JsonResponse
    {
        $studentId = Session::get('active_student_id');
        if (!$studentId) {
            return response()->json(['error' => 'No active student session'], 400);
        }

        $attendance = \App\Models\LiveClassAttendance::where('live_class_id', $liveClass->id)
            ->where('student_id', $studentId)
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

    public function calendarEvents(Request $request): \Illuminate\Http\JsonResponse
    {
        $student = Student::with('currentSession')->findOrFail(Session::get('active_student_id'));
        if (!$student->currentSession) {
            return response()->json([]);
        }
        $sectionId = $student->currentSession->section_id;

        $classes = LiveClass::where('section_id', $sectionId)
            ->with(['staff.user', 'subject'])
            ->get();

        $events = [];
        foreach ($classes as $class) {
            $bgColor = '#007bff'; // Scheduled -> Blue
            if ($class->isLive()) {
                $bgColor = '#dc3545'; // Live -> Red
            } elseif ($class->isEnded()) {
                $bgColor = '#6c757d'; // Ended -> Gray
            }

            $events[] = [
                'id' => $class->id,
                'title' => $class->title . ' (' . optional($class->subject)->name . ')',
                'start' => $class->start_time->toIso8601String(),
                'end' => $class->start_time->addMinutes($class->duration_minutes)->toIso8601String(),
                'backgroundColor' => $bgColor,
                'borderColor' => $bgColor,
                'extendedProps' => [
                    'status' => $class->status,
                    'teacher_name' => optional(optional($class->staff)->user)->name ?? 'Unassigned',
                    'duration' => $class->duration_minutes . ' mins',
                    'room_url' => route('parent.study-center.live-classes.room', $class),
                    'is_live' => $class->isLive(),
                    'is_scheduled' => $class->isScheduled(),
                    'is_ended' => $class->isEnded(),
                    'provider' => $class->provider,
                    'meeting_link' => $class->meeting_link
                ]
            ];
        }

        return response()->json($events);
    }
}