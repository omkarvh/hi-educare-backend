<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\ReportCardSetup;
use App\Models\StudentCategory;
use App\Models\StudentDocument;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentHouse;
use App\Models\StudentSession;
use App\Models\User;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Concerns\HasResourcePermissions;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{

    use HasResourcePermissions; // 2. Use the Trait

    public function __construct()
    {
        // 3. Just call the method with your resource name!
        // This will automatically apply 'student.list.view', 'student.admission.create', etc.
        $this->applyResourcePermissions('student');
    }

    /**
     * Display a listing of the resource, filtered by teacher's assigned classes.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $contextSessionId = \App\Support\AcademicContext::getSessionId();
        $currentSession = $contextSessionId 
            ? \App\Models\AcademicSession::find($contextSessionId) 
            : $user->school->currentSession();

        if (!$currentSession) {
            return redirect()->route('school.academic-sessions.index')
                ->with('warning', 'No active academic session found. Please create one and mark it as "Current" to manage students.');
        }

        $enr = Student::ENROLLMENT_ALIAS;

        if ($request->ajax()) {
            // "Unassigned" reveals active students with NO active enrollment in the
            // current session — the population that would otherwise be invisible
            // (new admissions not yet enrolled, or students not promoted into a
            // freshly-switched session). Closes the "students vanish" gap (L11).
            $showUnassigned = $request->input('enrollment') === 'unassigned';

            // Register view = everyone who was on the roll of this session, whatever
            // became of them since (promoted, graduated, left). Browsing a PAST
            // session is always a register — a closed year's list that hid everyone
            // who moved on would be an empty screen, which is the bug we are fixing.
            // In the CURRENT session it stays an explicit opt-in via the filter, so
            // day-to-day behaviour is unchanged.
            $showRegister = AcademicContext::isHistorical()
                || $request->input('enrollment') === 'register';

            $studentsQuery = Student::query()
                ->with(['currentSession.schoolClass', 'currentSession.section', 'siblings.currentSession.schoolClass']);

            if ($showUnassigned) {
                $studentsQuery->select('students.*')
                    ->where('students.status', 'active')
                    ->whereDoesntHave('sessions', function ($q) use ($currentSession) {
                        $q->where('academic_session_id', $currentSession->id)
                          ->where('status', 'active');
                    })
                    // Graduated students are finished, not awaiting enrollment — exclude them.
                    ->whereDoesntHave('sessions', fn ($q) => $q->where('status', 'graduated'));

                // The unassigned pool is an admin concern; teachers work by section.
                if ($user->user_type === 'teacher') {
                    $studentsQuery->whereRaw('1 = 0');
                }
            } else {
                // Roster = who I can act on right now. Register = who was on the roll.
                // Both join the enrollment row for the effective session and expose it
                // as enrollment_status / enrollment_class_id / enrollment_section_id.
                $showRegister
                    ? $studentsQuery->onRegister($currentSession->id)
                    : $studentsQuery->onRoster($currentSession->id);

                // Apply Teacher Restrictions
                if ($user->user_type === 'teacher' && $user->staff) {
                    $teacherSectionIds = $user->staff->getAllottedSectionIds();
                    if ($teacherSectionIds->isNotEmpty()) {
                        $studentsQuery->whereIn("{$enr}.section_id", $teacherSectionIds);
                    } else {
                        $studentsQuery->whereRaw('1 = 0');
                    }
                }

                // Apply Filters — against the enrollment row of the session being
                // viewed, so filtering a past year uses that year's class/section.
                if ($request->filled('class_id')) {
                    $studentsQuery->where("{$enr}.school_class_id", $request->class_id);
                }

                if ($request->filled('section_id')) {
                    $studentsQuery->where("{$enr}.section_id", $request->section_id);
                }
            }

            // Fee aggregates MUST be declared after the branch above. Both the
            // unassigned branch and joinEnrollment() (via onRoster/onRegister) call
            // ->select('students.*'), which resets the column list. Declaring these
            // sub-selects earlier would get wiped, so total_assigned/total_due would
            // silently render as 0.00 even when fees exist.
            $studentsQuery
                ->withSum('studentFees as total_fees', 'total_amount')
                ->withSum('studentFees as due_fees', 'due_amount');

            if ($request->filled('has_siblings')) {
                if ($request->has_siblings === 'yes') {
                    $studentsQuery->has('siblings', '>', 1);
                } elseif ($request->has_siblings === 'no') {
                    $studentsQuery->has('siblings', '<=', 1);
                }
            }

            // H-1 FIX: Cache currency_symbol once — avoids N+1 DB query per DataTables row
            $currencySymbol = Auth::user()->school->currency_symbol;

            $dataTable = DataTables::of($studentsQuery)
                ->addIndexColumn()
                ->orderColumn('roll_no', function ($query, $order) {
                    $query->orderByRaw('CAST(students.roll_no AS UNSIGNED) ' . $order);
                });

            if ($user->hasRole('school_admin')) {
                $dataTable->addColumn('checkbox', function ($row) {
                    return '<div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input student-checkbox" id="student_check_'.$row->id.'" value="'.$row->id.'">
                                <label class="custom-control-label" for="student_check_'.$row->id.'"></label>
                            </div>';
                });
            }

            return $dataTable->addColumn('photo', function ($row) {
                    $photoUrl = $row->photo ? \App\Support\Media::url($row->photo) : 'https://placehold.co/50x50/EBF2FA/7F92B4?text=' . substr($row->first_name, 0, 1);
                    return '<div class="student-avatar-frame mx-auto"><img src="' . $photoUrl . '" alt="' . $row->full_name . '" style="width:100%; height:100%; object-fit:cover;"></div>';
                })
                ->editColumn('first_name', fn($row) => $row->first_name . ' ' . $row->last_name)
                ->addColumn('class', function ($row) {
                    if ($row->currentSession) {
                        return ($row->currentSession->schoolClass->name ?? 'N/A') . ' (' . ($row->currentSession->section->name ?? 'N/A') . ')';
                    }
                    return 'N/A';
                })
                // How this student's year ended. Blank in roster views (everyone there
                // is by definition still studying) — meaningful only on the register.
                ->addColumn('outcome', function ($row) {
                    if (! isset($row->enrollment_status)) {
                        return '<span class="text-muted">-</span>';
                    }

                    return '<span class="badge badge-' . \App\Models\StudentSession::outcomeBadge($row->enrollment_status) . '">'
                        . e(\App\Models\StudentSession::outcomeLabel($row->enrollment_status))
                        . '</span>';
                })
                ->addColumn('siblings', function($row) {
                    $actualSiblings = $row->siblings->where('id', '!=', $row->id)->where('school_id', $row->school_id);
                    $count = $actualSiblings->count();
                    if ($count > 0) {
                        $names = $actualSiblings->map(fn($s) => $s->first_name . ' (' . ($s->currentSession->schoolClass->name ?? '') . ')')->join(', ');
                        return '<span class="badge-siblings" title="'.$names.'" data-toggle="tooltip"><i class="fas fa-users"></i> '.$count.' Sibling'.($count>1?'s':'').'</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('total_assigned', fn($row) => '<span class="badge-assigned">' . $currencySymbol . ' ' . number_format($row->total_fees ?? 0, 2) . '</span>')
                ->addColumn('total_due', function ($row) use ($currencySymbol) {
                    if (($row->due_fees ?? 0) > 0) {
                        return '<span class="badge-due-danger">' . $currencySymbol . ' ' . number_format($row->due_fees, 2) . '</span>';
                    }
                    return '<span class="badge-due-success">' . $currencySymbol . ' 0.00</span>';
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<div class="btn-action-group">';
                    $btn .= '<a href="' . route('school.students.show', $row->id) . '" class="btn btn-xs btn-view" title="View Profile"><i class="fas fa-eye"></i></a>';
                    if (Auth::user()->can('student.profile.edit')) {
                        $btn .= '<a href="' . route('school.students.edit', $row->id) . '" class="btn btn-xs btn-edit" title="Edit"><i class="fas fa-edit"></i></a>';
                        $btn .= '<button class="btn btn-xs btn-disable disable-btn" title="Disable" data-toggle="modal" data-target="#disableStudentModal" data-student-id="' . $row->id . '"><i class="fas fa-user-slash"></i></button>';
                    }
                    if (Auth::user()->can('student.profile.delete')) {
                        $btn .= '<a href="' . route('school.students.confirm-delete', $row->id) . '" class="btn btn-xs btn-delete" title="Permanently Delete"><i class="fas fa-trash"></i></a>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['checkbox', 'photo', 'outcome', 'siblings', 'total_assigned', 'total_due', 'actions'])
                ->make(true);
        }

        // Default view loading
        $classesQuery = SchoolClass::orderedByLevel();
        if ($user->user_type === 'teacher' && $user->staff) {
            $classesQuery->whereIn('id', $user->staff->getAllottedClassIds());
        }

        // Browsing a past session: the header count must match the register the
        // list is actually showing, otherwise the card says 0 while the table
        // shows 40 — the confusion that started this whole investigation.
        $isHistorical = AcademicContext::isHistorical();

        return view('school.student.students.index', [
            'classes' => $classesQuery->get(),
            'studentsCount' => Student::where('status', 'active')->count(),
            'sessionStudentsCount' => $isHistorical
                ? Student::onRegister($currentSession->id)->count()
                : Student::onRoster($currentSession->id)->count(),
            // Active students not enrolled in the current session (admin concern only).
            // Meaningless while browsing a closed year — nobody is "awaiting enrollment"
            // into 2026-27 in 2026-27's own past.
            'unassignedCount' => ($user->user_type === 'teacher' || $isHistorical) ? 0 : Student::where('status', 'active')
                ->whereDoesntHave('sessions', function($q) use ($currentSession) {
                    $q->where('academic_session_id', $currentSession->id)
                      ->where('status', 'active');
                })
                ->whereDoesntHave('sessions', fn ($q) => $q->where('status', 'graduated'))
                ->count(),
            'isHistorical' => $isHistorical,
            'viewedSession' => $currentSession,
            'selectedClass' => $request->class_id,
            'selectedSection' => $request->section_id,
            'categories' => StudentCategory::all(),
            'houses' => StudentHouse::where('school_id', Auth::user()->school_id)->get(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student, Request $request)
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(404);
        }

        $student->load([
            'user',
            'category',
            'documents',
            'currentSession.schoolClass',
            'currentSession.section',
            'siblings.currentSession.schoolClass',
            'siblings.currentSession.section',
            'studentFees.feeGroup',
            'studentFees.items.feeType',
            'studentHouse',
            'transportAssignment.route.vehicle',
            'transportAssignment.stop',
            'hostelAllocation.hostelRoom.hostel',
            'hostelAllocation.hostelRoom.roomType'
        ]);

        $customFields = CustomField::where('belongs_to', 'student')->get();
        $customFieldValues = $student->customFieldValues()
            ->pluck('value', 'custom_field_id');

        $parentUser = User::where('email', $student->guardian_email)
            ->where('school_id', $student->school_id)
            ->where('user_type', 'parent')
            ->first();

        // --- Attendance Data ---
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));
        $date = Carbon::createFromDate($year, $month, 1);
        $attendances = StudentAttendance::where('student_id', $student->id)->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month)->get()->keyBy(fn($item) => Carbon::parse($item->attendance_date)->format('j'));
        $daysInMonth = $date->copy()->daysInMonth;
        $startOfMonth = $date->copy()->startOfMonth()->dayOfWeek;
        $prevMonth = $date->copy()->subMonth();
        $nextMonth = $date->copy()->addMonth();

        // --- Exam & Report Card Data ---
        $reportCardSetups = ReportCardSetup::where('is_published', true)->get();
        $uploadedMarksheets = $student->uploadedMarksheets()->where('is_published', true)->get();

        // --- Behavior Score Data ---
        $currentSession = Auth::user()->school->currentSession();
        if (!$currentSession) {
            return redirect()->route('school.academic-sessions.index')
                ->with('warning', 'No active academic session found. Please create one and mark it as "Current" to view session-specific data.');
        }

        $behaviorRecords = $student->behaviorRecords()->where('academic_session_id', $currentSession->id)->with('staff.user')->latest('record_date')->get();
        $positiveCount = $behaviorRecords->where('type', 'positive')->count();
        $negativeCount = $behaviorRecords->where('type', 'negative')->count();
        $behaviorScore = $positiveCount - $negativeCount;

        return view('school.student.students.show', compact(
            'student',
            'customFields',
            'customFieldValues',
            'parentUser',
            'attendances',
            'date',
            'daysInMonth',
            'startOfMonth',
            'prevMonth',
            'nextMonth',
            'reportCardSetups',
            'uploadedMarksheets',
            'behaviorRecords',
            'behaviorScore',
            'positiveCount',
            'negativeCount'
        ));
    }

    /**
     * Resend login credentials to student or parent via notification.
     * This resets the password to the default format to ensure accessibility.
     */
    public function sendCredentials(Student $student, Request $request)
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        $type = $request->input('type'); // 'student' or 'parent'
        $channel = $request->input('channel', 'all'); // 'all', 'email', 'sms', 'whatsapp'
        $creds = [];
        $userToNotify = null;
        $fallbackEmail = null;

        if ($type === 'student') {
            $user = $student->user;
            if (!$user) {
                // Auto-create student user if missing
                $dob = \Carbon\Carbon::parse($student->date_of_birth)->format('dmY');
                $password = $student->admission_no . $dob;
                $username = !empty($student->student_email) ? $student->student_email : 'S' . $student->admission_no;

                $user = User::create([
                    'school_id' => $student->school_id,
                    'name'      => $student->full_name,
                    'email'     => $username,
                    'password'  => Hash::make($password),
                    'user_type' => 'student',
                ]);
                $student->update(['user_id' => $user->id]);
            } else {
                // Reset to Default: AdmNo + DOB(dmY)
                $dob = \Carbon\Carbon::parse($student->date_of_birth)->format('dmY');
                $password = $student->admission_no . $dob;
                $user->update(['password' => Hash::make($password)]);
            }

            $creds['student'] = [
                'username' => $user->email,
                'password' => $password,
            ];
            $userToNotify = $user;

            $fallbackEmail = $student->getEmail('student');
        } elseif ($type === 'parent') {
            $parentUsername = $student->guardian_email; // This is the username stored in student record

            // Try to find by stored username (guardian_email field)
            $user = User::where('email', $parentUsername)
                ->where('school_id', $student->school_id)
                ->where('user_type', 'parent')
                ->first();

            // If not found, try to find by parent_email field if it exists
            if (!$user && !empty($student->parent_email)) {
                $user = User::where('email', $student->parent_email)
                    ->where('school_id', $student->school_id)
                    ->where('user_type', 'parent')
                    ->first();

                // If found via parent_email, update guardian_email to match (Sync)
                if ($user) {
                    $student->update(['guardian_email' => $user->email]);
                    $parentUsername = $user->email;
                }
            }

            $fallbackEmail = $student->getEmail('parent');

            if (!$user) {
                // Auto-create parent user if missing
                // Use existing guardian_email as username, or generate new one from phone
                $username = !empty($parentUsername) ? $parentUsername : 'P' . preg_replace('/[^0-9]/', '', $student->father_phone);

                // Ensure unique username
                if (User::where('email', $username)->exists()) {
                    $username = $username . rand(100, 999);
                }

                $password = preg_replace('/[^0-9]/', '', $student->father_phone);
                if (empty($password)) {
                    $password = strtoupper(Str::random(6));
                }

                $user = User::create([
                    'school_id' => $student->school_id,
                    'name'      => $student->guardian_name ?? 'Parent',
                    'email'     => $username,
                    'password'  => Hash::make($password),
                    'user_type' => 'parent',
                ]);

                // Update student record to link to this new username
                $student->update(['guardian_email' => $username]);
            } else {
                // Reset Password
                $password = preg_replace('/[^0-9]/', '', $student->father_phone);
                if (empty($password)) {
                    $password = strtoupper(Str::random(6));
                }
                $user->update(['password' => Hash::make($password)]);
            }

            $creds['parent'] = [
                'username' => $user->email,
                'password' => $password,
            ];
            $userToNotify = $user;
            // $fallbackEmail already resolved above
        } else {
            if ($request->ajax()) {
                return response()->json(['error' => 'Invalid credential type.'], 422);
            }
            return back()->with('error', 'Invalid credential type.');
        }

        // S2 FIX: Flash the generated credentials so the admin can see/copy them
        session()->flash('generated_credentials', $creds);

        // Defer notification dispatch until AFTER the HTTP response is sent.
        // This prevents the AJAX from hanging when QUEUE_CONNECTION=sync,
        // because the notification's email deliverability check (checkdnsrr)
        // can block for 30+ seconds on invalid domains.
        $notificationCreds = $creds;
        $notificationChannel = $channel;
        app()->terminating(function () use ($student, $notificationCreds, $notificationChannel) {
            try {
                $student->notify(new \App\Notifications\LoginCredentialNotification($student, $notificationCreds, $notificationChannel));
            } catch (\Exception $e) {
                Log::error('Credential Notification Error: ' . $e->getMessage());
            }
        });

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => ucfirst($type) . ' credentials reset & notification queued.']);
        }

        return back()->with('success', ucfirst($type) . ' credentials generated and sent successfully.');
    }

    /**
     * Display a printable version of the student profile.
     */
    public function print(Student $student, Request $request)
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(404);
        }

        $student->load([
            'user',
            'category',
            'documents',
            'currentSession.schoolClass',
            'currentSession.section',
            'studentFees.feeGroup',
            'studentFees.items.feeType',
            'studentHouse',
            'transportAssignment.route.vehicle',
            'transportAssignment.stop',
            'hostelAllocation.hostelRoom.hostel',
            'hostelAllocation.hostelRoom.roomType'
        ]);

        $customFields = CustomField::where('belongs_to', 'student')->get();
        $customFieldValues = $student->customFieldValues()
            ->pluck('value', 'custom_field_id');

        $parentUser = User::where('email', $student->guardian_email)
            ->where('school_id', $student->school_id)
            ->where('user_type', 'parent')
            ->first();

        // --- Fees Summary ---
        $feeStats = [
            'total_amount' => $student->studentFees->sum('total_amount'),
            'paid_amount' => $student->studentFees->sum('paid_amount'),
            'discount_amount' => $student->studentFees->sum('discount_amount'),
            'due_amount' => $student->studentFees->sum('due_amount'), // Or recalculate: total - paid - discount
        ];

        // --- Attendance Summary ---
        // Fix: StudentAttendance does not have academic_session_id. 
        // We will filter by the current year or the session's year if parseable.
        // For safety and simplicity, we use the current year as a proxy for the current session.
        // P2 FIX: Single query with conditional count instead of 2 separate queries
        $year = date('Y');
        $attendanceAgg = StudentAttendance::where('student_id', $student->id)
            ->whereYear('attendance_date', $year)
            ->selectRaw('COUNT(*) as total_days, SUM(CASE WHEN status IN ("present","late","half_day") THEN 1 ELSE 0 END) as present_days')
            ->first();

        $totalDays = $attendanceAgg->total_days ?? 0;
        $presentDays = $attendanceAgg->present_days ?? 0;
        $percentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;
        $attendanceStats = ['total' => $totalDays, 'present' => $presentDays, 'percentage' => $percentage];

        return view('school.student.students.print', compact(
            'student',
            'customFields',
            'customFieldValues',
            'parentUser',
            'attendanceStats',
            'feeStats'
        ));
    }

    /**
     * Display a printable version of the student admission form.
     */
    public function printAdmissionForm(Student $student, Request $request)
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(404);
        }

        $student->load([
            'user',
            'category',
            'documents',
            'currentSession.schoolClass',
            'currentSession.section',
            'studentFees.feeGroup',
            'studentFees.items.feeType',
            'studentHouse',
            'transportAssignment.route.vehicle',
            'transportAssignment.stop',
            'hostelAllocation.hostelRoom.hostel',
            'hostelAllocation.hostelRoom.roomType'
        ]);

        $customFields = CustomField::where('belongs_to', 'student')->get();
        $customFieldValues = $student->customFieldValues()
            ->pluck('value', 'custom_field_id');

        $parentUser = User::where('email', $student->guardian_email)
            ->where('school_id', $student->school_id)
            ->where('user_type', 'parent')
            ->first();

        // --- Fees Summary ---
        $feeStats = [
            'total_amount' => $student->studentFees->sum('total_amount'),
            'paid_amount' => $student->studentFees->sum('paid_amount'),
            'discount_amount' => $student->studentFees->sum('discount_amount'),
            'due_amount' => $student->studentFees->sum('due_amount'), // Or recalculate: total - paid - discount
        ];

        // --- Attendance Summary ---
        $year = date('Y');
        $attendanceAgg = StudentAttendance::where('student_id', $student->id)
            ->whereYear('attendance_date', $year)
            ->selectRaw('COUNT(*) as total_days, SUM(CASE WHEN status IN ("present","late","half_day") THEN 1 ELSE 0 END) as present_days')
            ->first();

        $totalDays = $attendanceAgg->total_days ?? 0;
        $presentDays = $attendanceAgg->present_days ?? 0;
        $percentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;
        $attendanceStats = ['total' => $totalDays, 'present' => $presentDays, 'percentage' => $percentage];

        return view('school.student.students.print-admission-form', compact(
            'student',
            'customFields',
            'customFieldValues',
            'parentUser',
            'attendanceStats',
            'feeStats'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $school = Auth::user()->school;
        $plan = $school->plan;
        if (!$plan) {
            return redirect()->route('school.dashboard')->with('error', 'Your school is not subscribed to a plan. Please contact support.');
        }
        $currentStudentCount = Student::where('status', 'active')->count();
        $limitReached = $currentStudentCount >= $plan->max_students;

        $classes = SchoolClass::orderedByLevel()->get();
        $categories = StudentCategory::all();
        $customFields = CustomField::where('school_id', $school->id)
            ->where('belongs_to', 'student')
            ->get();
        $feeGroups = FeeGroup::where('school_id', $school->id)->orderBy('name')->get();
        $houses = StudentHouse::where('school_id', $school->id)->get();

        return view('school.student.students.create', compact('classes', 'categories', 'customFields', 'limitReached', 'plan', 'feeGroups', 'houses'));
    }

    /**
     * Generate next sequence for admission and roll numbers.
     */
    public function generateNumbers(Request $request, \App\Services\StudentNumberService $studentNumberService)
    {
        $school = Auth::user()->school;
        $response = [];

        if ($request->type === 'admission') {
            // NOTE: this does NOT consume the sequence — the counter only advances
            // once a student is actually saved (syncAdmissionCounter). Two admins
            // clicking "Auto" therefore see the same number; generateAdmissionNo()
            // skips numbers already taken in this school so the preview is at
            // least never a known-dead number.
            $response['admission_no'] = $studentNumberService->generateAdmissionNo($school);
        }

        if ($request->type === 'roll' && $request->filled('class_id')) {
            $response['roll_no'] = $studentNumberService->generateRollNo($school, $request->class_id, $request->section_id);
        }

        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(\App\Http\Requests\School\StoreStudentRequest $request): \Illuminate\Http\RedirectResponse|JsonResponse
    {
        $school = Auth::user()->school;

        // Validation lives in StoreStudentRequest, which shares AdmissionFieldChecker
        // with the live inline check on the form — so a field the admin saw turn
        // green cannot be rejected here.

        try {
            // The entire student-creation path lives in one canonical service so
            // the Lead Management conversion bridge admits students identically.
            // $request->all() already merges scalar input + uploaded files.
            $result = app(\App\Services\Student\StudentAdmissionService::class)
                ->admit($school, $request->all());

            $generatedCredentials = $result['credentials'];
            $student = $result['student'];

            if (!empty($generatedCredentials)) {
                session()->flash('generated_credentials', $generatedCredentials);

                if ($school->whatsapp_enabled || $school->notificationSettings()->exists()) {
                    try {
                        $student->notify(new \App\Notifications\LoginCredentialNotification($student, $generatedCredentials));
                    } catch (\Exception $e) {
                        Log::error("Failed to send admission notification: " . $e->getMessage());
                    }
                }
            }

            $message = 'Student admitted successfully!';
            if ($linked = ($result['linked_parent'] ?? null)) {
                // Attaching to an existing parent is the right thing for a
                // sibling, but the admin should know it happened.
                $message .= ' Linked to the existing parent account of ' . $linked->name
                    . ' (' . $linked->email . ') — no new parent login was created.';
            }

            // The form posts over fetch so a rejected submit never navigates away
            // and the admin keeps their uploads. Success still goes through the
            // normal redirect + flash, the JS just follows it.
            if ($request->expectsJson()) {
                return response()->json([
                    'ok'       => true,
                    'message'  => $message,
                    'redirect' => route('school.students.index'),
                ]);
            }

            return redirect()->route('school.students.index')->with('success', $message);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            // Safety net for uniqueness collisions validation can't foresee —
            // e.g. the auto-generated login ('S' + admission no / 'P' + phone)
            // already exists in another school (users.email is global).
            Log::error("Student Admission Failed: " . $e->getMessage());
            $friendly = ($e->errorInfo[1] ?? null) === 1062
                ? 'Admission failed: a login with this email/username already exists on the platform (it may be auto-generated from the admission number or phone). Please provide a unique student/parent email and try again.'
                : 'Admission failed due to a database error. Please try again or contact support.';

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $friendly], 422);
            }

            return redirect()->back()->with('error', $friendly)->withInput();
        } catch (\Exception $e) {
            Log::error("Student Admission Failed: " . $e->getMessage());

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Admission Failed: ' . $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', 'Admission Failed: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(404);
        }
        $school = Auth::user()->school;

        $student->load('documents', 'user');
        $classes = SchoolClass::orderedByLevel()->get();
        $categories = StudentCategory::all();
        $houses = StudentHouse::where('school_id', $school->id)->get();
        $feeGroups = FeeGroup::where('school_id', $school->id)->orderBy('name')->get();

        $assignedFeeGroupIds = $student->studentFees()->pluck('fee_group_id')->toArray();
        // ... custom field fetching ...
        $customFields = CustomField::where('school_id', $school->id)
            ->where('belongs_to', 'student')
            ->get();

        $customFieldValues = $student->customFieldValues()
            ->whereIn('custom_field_id', $customFields->pluck('id'))
            ->pluck('value', 'custom_field_id');

        return view('school.student.students.edit', compact('student', 'classes', 'categories', 'houses', 'feeGroups', 'assignedFeeGroupIds', 'customFields', 'customFieldValues'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student): \Illuminate\Http\RedirectResponse|JsonResponse
    {
        if ($student->school_id !== Auth::user()->school_id) {
            abort(404);
        }
        $school = Auth::user()->school;

        try {
            $request->validate([
                'admission_no' => ['required', 'string', 'max:255', Rule::unique('students')->where('school_id', $school->id)->ignore($student->id)],
                'roll_no' => 'required|string|max:255',
                'admission_date' => 'nullable|date',
                'biometric_id' => ['nullable', 'string', 'max:255', Rule::unique('students')->where('school_id', $school->id)->ignore($student->id)],
                // Class/Section are locked on edit — passed as hidden fields with existing values
                'school_class_id' => 'nullable|exists:school_classes,id',
                'section_id' => 'nullable|exists:sections,id',
                'photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
                'middle_name' => 'nullable|string|max:255',
                'place_of_birth' => 'nullable|string|max:255',
                'nationality' => 'nullable|string|max:255',
                'sub_caste' => 'nullable|string|max:255',
                'is_bpl' => 'nullable|boolean',
                'is_rte' => 'nullable|boolean',
                'pen_number' => 'nullable|string|max:255',
                'father_name' => 'required|string|max:255',
                'father_middle_name' => 'nullable|string|max:255',
                'father_phone' => 'required|string|max:255',
                'father_qualification' => 'nullable|string|max:255',
                'father_annual_income' => 'nullable|string|max:255',
                'father_aadhaar' => 'nullable|string|max:20',
                'father_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
                'mother_name' => 'nullable|string|max:255',
                'mother_middle_name' => 'nullable|string|max:255',
                'mother_phone' => 'nullable|string|max:255',
                'mother_qualification' => 'nullable|string|max:255',
                'mother_aadhaar' => 'nullable|string|max:20',
                'mother_photo' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:2048',
                'student_phone' => 'nullable|string|max:255',
                'student_category_id' => ['nullable', Rule::exists('student_categories', 'id')->where('school_id', $school->id)],
                'student_house_id' => ['nullable', Rule::exists('student_houses', 'id')->where('school_id', $school->id)],
                'religion' => 'nullable|string|max:255',
                'caste' => 'nullable|string|max:255',
                'mother_tongue' => 'nullable|string|max:255',
                'blood_group' => 'nullable|string|max:255',
                'height' => 'nullable|string|max:255',
                'weight' => 'nullable|string|max:255',
                'medical_history' => 'nullable|string',
                'bank_account_no' => 'nullable|string|max:255',
                'bank_name' => 'nullable|string|max:255',
                'ifsc_code' => 'nullable|string|max:255',
                'emergency_contact_name' => 'nullable|string|max:255',
                'emergency_contact_phone' => 'nullable|string|max:255',
                'previous_school_details' => 'nullable|string',
                'student_email' => ['nullable', 'string', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
                'parent_email' => ['nullable', 'email', 'max:255'],
                'parent_type' => 'nullable|in:current,existing',
                'existing_parent_id' => 'required_if:parent_type,existing|nullable|exists:users,id',
            ]);

            $skippedFeeGroups = [];

            DB::transaction(function () use ($request, $student, $school, &$skippedFeeGroups) {
                // R2-S1 FIX: Explicit $request->only() prevents mass-assignment of sensitive fields
                $studentData = $request->only([
                    'admission_no',
                    'roll_no',
                    'admission_date',
                    'biometric_id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'gender',
                    'date_of_birth',
                    'place_of_birth',
                    'nationality',
                    'student_category_id',
                    'student_house_id',
                    'religion',
                    'caste',
                    'sub_caste',
                    'mother_tongue',
                    'blood_group',
                    'height',
                    'weight',
                    'medical_history',
                    'bank_account_no',
                    'bank_name',
                    'ifsc_code',
                    'emergency_contact_name',
                    'emergency_contact_phone',
                    'national_id_number',
                    'pen_number',
                    'father_name',
                    'father_middle_name',
                    'father_phone',
                    'father_occupation',
                    'father_qualification',
                    'father_annual_income',
                    'father_aadhaar',
                    'mother_name',
                    'mother_middle_name',
                    'mother_phone',
                    'mother_occupation',
                    'mother_qualification',
                    'mother_aadhaar',
                    'guardian_is',
                    'guardian_name',
                    'guardian_relation',
                    'guardian_phone',
                    'guardian_occupation',
                    'guardian_address',
                    'guardian_email',
                    'current_address',
                    'permanent_address',
                    'previous_school_details',
                    'student_phone',
                    'student_email',
                    'parent_email',
                ]);

                // Boolean checkbox fields (unchecked = not sent)
                $studentData['is_bpl'] = $request->boolean('is_bpl');
                $studentData['is_rte'] = $request->boolean('is_rte');

                if ($request->hasFile('photo')) {
                    if ($student->photo) {
                        Storage::disk('public')->delete($student->photo);
                    }
                    $studentData['photo'] = $request->file('photo')->store('student_photos', 'public');
                }
                if ($request->hasFile('father_photo')) {
                    if ($student->father_photo) {
                        Storage::disk('public')->delete($student->father_photo);
                    }
                    $studentData['father_photo'] = $request->file('father_photo')->store('parent_photos', 'public');
                }
                if ($request->hasFile('mother_photo')) {
                    if ($student->mother_photo) {
                        Storage::disk('public')->delete($student->mother_photo);
                    }
                    $studentData['mother_photo'] = $request->file('mother_photo')->store('parent_photos', 'public');
                }

                // --- PARENT / GUARDIAN DATA SYNC LOGIC ---
                $oldGuardianEmail = $student->guardian_email;
                $newParentEmail = $request->input('parent_email');

                if ($request->input('parent_type') === 'existing' && $request->filled('existing_parent_id')) {
                    $parentUser = User::where('id', $request->existing_parent_id)
                        ->where('school_id', $school->id)
                        ->first();

                    if (!$parentUser) {
                        throw new \Exception('Selected parent account is invalid or belongs to another school.');
                    }
                    
                    // Fetch details from the existing sibling
                    $existingStudent = Student::where('guardian_email', $parentUser->email)->where('school_id', $school->id)->first();
                    if ($existingStudent) {
                        $studentData['father_name'] = $existingStudent->father_name;
                        $studentData['father_middle_name'] = $existingStudent->father_middle_name;
                        $studentData['father_phone'] = $existingStudent->father_phone;
                        $studentData['father_occupation'] = $existingStudent->father_occupation;
                        $studentData['father_qualification'] = $existingStudent->father_qualification;
                        $studentData['father_annual_income'] = $existingStudent->father_annual_income;
                        $studentData['father_aadhaar'] = $existingStudent->father_aadhaar;
                        $studentData['father_photo'] = $existingStudent->father_photo;
                        $studentData['mother_name'] = $existingStudent->mother_name;
                        $studentData['mother_middle_name'] = $existingStudent->mother_middle_name;
                        $studentData['mother_phone'] = $existingStudent->mother_phone;
                        $studentData['mother_occupation'] = $existingStudent->mother_occupation;
                        $studentData['mother_qualification'] = $existingStudent->mother_qualification;
                        $studentData['mother_aadhaar'] = $existingStudent->mother_aadhaar;
                        $studentData['mother_photo'] = $existingStudent->mother_photo;
                        $studentData['guardian_address'] = $existingStudent->guardian_address;
                    } else {
                        $studentData['father_name'] = $parentUser->name;
                        $studentData['father_phone'] = preg_replace('/[^0-9]/', '', $parentUser->email);
                    }
                    
                    $studentData['parent_email'] = $existingStudent->parent_email ?? $parentUser->email;
                    $studentData['guardian_email'] = $parentUser->email;
                    
                    if ($request->guardian_is === 'father') {
                        $studentData['guardian_name'] = $studentData['father_name'] ?? null;
                        $studentData['guardian_phone'] = $studentData['father_phone'] ?? null;
                        $studentData['guardian_occupation'] = $studentData['father_occupation'] ?? null;
                        $studentData['guardian_relation'] = 'Father';
                    }
                } else {
                    if ($oldGuardianEmail) {
                        $parentUser = User::where('email', $oldGuardianEmail)
                            ->where('school_id', $school->id)
                            ->where('user_type', 'parent')
                            ->first();

                        if ($parentUser) {
                            // Sync the Parent User's name if we are editing the details of the guardian who owns the account.
                            if ($request->guardian_is === 'father' && $request->filled('father_name')) {
                                $parentUser->update(['name' => $request->father_name]);
                            }

                            // Handle changing the parent email in the UI
                            if ($newParentEmail && $newParentEmail !== $oldGuardianEmail) {
                                // Check if anyone else (another student) is using this old email
                                $otherKids = Student::where('guardian_email', $oldGuardianEmail)->where('id', '!=', $student->id)->exists();

                                // Check if the new email already belongs to a DIFFERENT parent account
                                $newEmailTaken = User::where('email', $newParentEmail)->where('school_id', $school->id)->where('id', '!=', $parentUser->id)->exists();

                                if (!$otherKids && !$newEmailTaken) {
                                    // Safe to completely rename the email on the existing parent account
                                    $parentUser->update(['email' => $newParentEmail]);
                                    $studentData['guardian_email'] = $newParentEmail;
                                } else {
                                    // Just link this specific student record to the new email, leave old parent account alone
                                    $studentData['guardian_email'] = $newParentEmail;
                                    if (!$newEmailTaken) {
                                        // Create a fresh parent account for this new email
                                        $cleanedPhone = preg_replace('/[^0-9]/', '', $request->father_phone);
                                        User::create([
                                            'school_id' => $school->id,
                                            'name'      => $request->father_name ?? 'Parent',
                                            'email'     => $newParentEmail,
                                            'password'  => Hash::make(!empty($cleanedPhone) ? $cleanedPhone : strtoupper(\Illuminate\Support\Str::random(6))),
                                            'user_type' => 'parent',
                                        ]);
                                    }
                                }
                            }
                        }
                    } elseif ($newParentEmail) {
                        // Didn't have a guardian email before, but now they typed one in (Legacy Fix)
                        $studentData['guardian_email'] = $newParentEmail;
                        $exists = User::where('email', $newParentEmail)->where('school_id', $school->id)->exists();
                        if (!$exists) {
                            $cleanedPhone = preg_replace('/[^0-9]/', '', $request->father_phone);
                            User::create([
                                'school_id' => $school->id,
                                'name'      => $request->father_name ?? 'Parent',
                                'email'     => $newParentEmail,
                                'password'  => Hash::make(!empty($cleanedPhone) ? $cleanedPhone : strtoupper(\Illuminate\Support\Str::random(6))),
                                'user_type' => 'parent',
                            ]);
                        }
                    }
                }

                $student->update($studentData);

                if ($student->user && $request->filled('student_email')) {
                    $student->user->update(['email' => $request->student_email]);
                }

                // ARCHITECTURAL GUARD: Class/Section changes are BLOCKED on edit.
                // Only Promotion or Transfer workflows may change a student's class.
                // Ensure student has a session record (idempotent — does NOT change class/section).
                $currentAcademicSession = app(\App\Services\Academic\AcademicYearService::class)->current($school->id);
                $existingSession = $student->sessions()
                    ->where('academic_session_id', $currentAcademicSession->id)
                    ->first();
                if (!$existingSession) {
                    // Only create if missing (new admission edge-case during edit)
                    $student->sessions()->create([
                        'academic_session_id' => $currentAcademicSession->id,
                        'school_class_id' => $request->school_class_id,
                        'section_id' => $request->section_id,
                    ]);
                }
                // If session exists, do NOT touch class/section — they are immutable on edit.

                $currentGroupIds = $student->studentFees()->pluck('fee_group_id')->toArray();
                $newGroupIds = $request->input('fee_group_ids', []);
                $groupsToRemove = array_diff($currentGroupIds, $newGroupIds);
                $groupsToAdd = array_diff($newGroupIds, $currentGroupIds);

                if (!empty($groupsToRemove)) {
                    // CRITICAL SAFETY GUARD (Receipt-Loss Fix):
                    // A bulk relation ->delete() here hard-deletes student_fees, and the
                    // fee_deposits FK (ON DELETE CASCADE) silently destroys every receipt
                    // attached to them — bypassing soft-deletes, observers and audits.
                    // Only remove fee groups that have zero financial history; skip the rest.
                    $feesToRemove = $student->studentFees()
                        ->whereIn('fee_group_id', $groupsToRemove)
                        ->with('feeGroup')
                        ->withCount(['deposits' => fn($q) => $q->withTrashed()])
                        ->get();

                    foreach ($feesToRemove as $fee) {
                        $hasHistory = $fee->deposits_count > 0
                            || (float) $fee->paid_amount > 0
                            || (float) ($fee->discount_amount ?? 0) > 0;

                        if ($hasHistory) {
                            $skippedFeeGroups[] = $fee->feeGroup?->name ?? "Fee Group #{$fee->fee_group_id}";
                            continue;
                        }

                        $fee->items()->delete();
                        $fee->delete();
                    }
                }
                foreach ($groupsToAdd as $feeGroupId) {
                    $this->assignFeeGroup($student, $feeGroupId);
                }

                if ($request->has('documents')) {
                    foreach ($request->documents as $doc) {
                        if (isset($doc['name']) && isset($doc['file'])) {
                            $filePath = $doc['file']->store('student_documents/' . $student->id, \App\Support\Media::diskFor('student_documents'));
                            $student->documents()->create(['name' => $doc['name'], 'file_path' => $filePath]);
                        }
                    }
                }

                // Update Custom Fields logic
                if ($request->has('custom_fields') || $request->hasFile('custom_fields')) {
                    $customFieldsInput = $request->all()['custom_fields'] ?? [];
                    foreach ($customFieldsInput as $fieldId => $value) {
                        // record_type is part of the lookup key, not an afterthought:
                        // without it this would collide with the staff member whose
                        // id happens to match this student's.
                        $key = [
                            'custom_field_id' => $fieldId,
                            'record_type'     => CustomFieldValue::TYPE_STUDENT,
                            'record_id'       => $student->id,
                        ];

                        if ($request->hasFile("custom_fields.{$fieldId}")) {
                            $file = $request->file("custom_fields.{$fieldId}");
                            $path = \App\Support\Media::store($file, 'custom_fields');
                            CustomFieldValue::updateOrCreate($key, ['value' => $path]);
                        } elseif (!is_null($value) && $value !== '') {
                            CustomFieldValue::updateOrCreate($key, ['value' => $value]);
                        } else {
                            // Field was cleared — remove existing value if any
                            CustomFieldValue::where($key)->delete();
                        }
                    }
                }
            });

            $msg = 'Student details updated successfully.';
            if (!empty($skippedFeeGroups)) {
                $msg .= ' Note: the following fee groups were NOT removed because payments/receipts exist for them: '
                    . implode(', ', array_unique($skippedFeeGroups))
                    . '. Revert their payments first if you really need to unassign them.';
            }

            // Edit shares _form.blade.php with the admission screen, so it posts
            // over fetch too and must answer in the same shape.
            if ($request->expectsJson()) {
                return response()->json([
                    'ok'       => true,
                    'message'  => $msg,
                    'redirect' => route('school.students.index'),
                ]);
            }

            return redirect()->route('school.students.index')->with('success', $msg);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error("Student Update Failed ID {$student->id}: " . $e->getMessage());

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Update Failed: ' . $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', 'Update Failed: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Regenerate password for a student or parent user.
     */
    public function regeneratePassword(User $user)
    {
        if ($user->school_id !== Auth::user()->school_id) {
            abort(403, 'Unauthorized action.');
        }

        $newPassword = ($user->user_type === 'parent') ? strtoupper(Str::random(6)) : rand(100000, 999999);

        $user->update(['password' => Hash::make($newPassword)]);

        // Flash once for display — never stored in DB
        return redirect()->back()->with('success', "Password for username <strong>{$user->email}</strong> regenerated: <strong>{$newPassword}</strong>");
    }

    /**
     * Delete a student document.
     */
    public function destroyDocument(StudentDocument $document): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if ($document->student->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        \App\Support\Media::delete($document->file_path);
        $document->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Document deleted successfully.']);
        }

        return redirect()->back()->with('success', 'Document deleted successfully.');
    }

    /**
     * Search for existing parent users via AJAX for Select2.
     */
    public function searchParents(Request $request): JsonResponse
    {
        $searchTerm = $request->query('q'); // FIX: Changed 'term' to 'q'
        if (!$searchTerm) {
            return response()->json([]);
        }

        $schoolId = Auth::user()->school_id;
        $digits = preg_replace('/[^0-9]/', '', $searchTerm);

        $parentUsers = User::where('school_id', $schoolId)
            ->where('user_type', 'parent')
            ->where(function ($query) use ($searchTerm, $digits, $schoolId) {
                $query->where('email', 'LIKE', '%' . $searchTerm . '%')
                    ->orWhere('name', 'LIKE', '%' . $searchTerm . '%');

                // The Select2 promises "Name, Email or Phone" but used to search
                // only the first two. A parent whose login is the derived
                // P{digits} matched by luck; one with a real email address never
                // did — their number lives on the child's record.
                if (strlen($digits) >= 6) {
                    $query->orWhereIn('email', function ($sub) use ($digits, $schoolId) {
                        $sub->select('guardian_email')
                            ->from('students')
                            ->where('school_id', $schoolId)
                            ->whereNotNull('guardian_email')
                            ->where(function ($q) use ($digits) {
                                foreach (\App\Services\Student\AdmissionFieldChecker::PHONE_COLUMNS as $column) {
                                    $q->orWhereRaw(
                                        \App\Services\Student\AdmissionFieldChecker::normalizedPhoneSql($column) . ' LIKE ?',
                                        ['%' . $digits . '%']
                                    );
                                }
                            });
                    });
                }
            })
            ->take(10)->get();

        // P1 FIX: Batch-load all student info by guardian_email (1 query instead of N)
        $parentEmails = $parentUsers->pluck('email')->toArray();
        $studentInfoMap = Student::whereIn('guardian_email', $parentEmails)
            ->where('school_id', $schoolId)
            ->get()
            ->keyBy('guardian_email');

        $results = [];
        foreach ($parentUsers as $parent) {
            $studentInfo = $studentInfoMap->get($parent->email);

            // Show the number when we know it — searching by phone and getting
            // back only names and emails leaves the admin guessing which parent
            // they just found.
            $phone = $studentInfo->father_phone ?? $studentInfo->mother_phone ?? null;
            $label = $phone
                ? "{$parent->name} — {$phone} ({$parent->email})"
                : "{$parent->name} ({$parent->email})";

            $results[] = [
                'id' => $parent->id,
                'text' => $label,
                'father_name' => $studentInfo->father_name ?? $parent->name,
                'father_phone' => $studentInfo->father_phone ?? '',
                'father_occupation' => $studentInfo->father_occupation ?? '',
                'mother_name' => $studentInfo->mother_name ?? '',
                'mother_phone' => $studentInfo->mother_phone ?? '',
                'mother_occupation' => $studentInfo->mother_occupation ?? '',
                'parent_email' => $parent->email,
                'guardian_address' => $studentInfo->guardian_address ?? ''
            ];
        }

        return response()->json(['results' => $results]);
    }

    /**
     * Helper method to assign a fee group and its items to a student.
     */
    private function assignFeeGroup(Student $student, $feeGroupId)
    {
        // R2-S2 FIX: School-scope the fee group lookup to prevent cross-school access
        $feeGroup = FeeGroup::with('feeTypes')->where('school_id', $student->school_id)->findOrFail($feeGroupId);
        $totalGroupAmount = $feeGroup->feeTypes->sum('pivot.amount');

        // school_id explicitly — see the note in StudentAdmissionService::assignFeeGroup().
        $studentFee = StudentFee::firstOrCreate(
            ['student_id' => $student->id, 'fee_group_id' => $feeGroupId],
            [
                'school_id' => $student->school_id,
                'total_amount' => $totalGroupAmount,
                'due_amount' => $totalGroupAmount,
                'status' => 'unpaid',
            ]
        );

        if ($studentFee->wasRecentlyCreated) {
            foreach ($feeGroup->feeTypes as $feeType) {
                StudentFeeItem::create([
                    'school_id' => $student->school_id,
                    'student_fee_id' => $studentFee->id,
                    'fee_type_id' => $feeType->id,
                    'due_date' => $feeType->pivot->due_date,
                    'amount' => $feeType->pivot->amount,
                    'due_amount' => $feeType->pivot->amount,
                    'status' => 'unpaid',
                ]);
            }
        }
    }

    // Opening-due-balance creation now lives in App\Services\Student\StudentAdmissionService
    // (the single canonical admission path shared with the Lead conversion bridge).

    public function select2Search(Request $request)
    {
        if (!$request->term) {
            return response()->json(['results' => []]);
        }

        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        $students = Student::where('school_id', auth()->user()->school_id) // Explicitly check school_id
            ->where('status', 'active')
            ->whereHas('sessions', fn($q) => $q->where('academic_session_id', $currentSessionId))
            ->where(function ($q) use ($request) {
                $q->where('first_name', 'LIKE', '%' . $request->term . '%')
                    ->orWhere('last_name', 'LIKE', '%' . $request->term . '%')
                    ->orWhere('admission_no', 'LIKE', '%' . $request->term . '%');
            })
            ->with(['sessions.schoolClass', 'sessions.section'])
            ->limit(10)
            ->get();

        $results = $students->map(function ($student) {
            $session = $student->sessions->first();
            // Defensive check in case session data is missing
            if ($session && $session->schoolClass && $session->section) {
                $text = "{$student->fullName} ({$student->admission_no}) - Class: {$session->schoolClass->name} ({$session->section->name})";
                return ['id' => $student->id, 'text' => $text];
            }
            return null;
        })->filter(); // filter() removes any null results

        return response()->json(['results' => $results->values()]);
    }


    /**
     * =========================================================================
     * THE DEFINITIVE FIX: A dedicated method for Select2 AJAX searches,
     * now correctly scoped to the current school.
     * =========================================================================
     */
    public function searchForSelect2(Request $request)
    {
        $searchTerm = $request->q;
        $schoolId = Auth::user()->school_id;

        Log::info("Student Search AJAX: Term='{$searchTerm}', School={$schoolId}");

        $query = Student::where('school_id', $schoolId)
            ->where('status', 'active');

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                // Search by Admission Number 
                $q->where('admission_no', 'LIKE', '%' . $searchTerm . '%');

                // Search by Name components
                $words = explode(' ', $searchTerm);
                foreach ($words as $word) {
                    if (empty($word)) continue;
                    $q->orWhere('first_name', 'LIKE', '%' . $word . '%')
                      ->orWhere('last_name', 'LIKE', '%' . $word . '%');
                }

                // Also allow searching by the concatenated full name
                $q->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $searchTerm . '%']);
            });
        }

        $students = $query->limit(20)->get();

        $results = $students->map(function ($student) {
            return [
                'id' => $student->id,
                'text' => $student->fullName . ' (Adm No: ' . $student->admission_no . ')'
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Show the confirmation page before permanently deleting a student.
     */
    public function confirmDelete(Student $student)
    {
        // H-4 FIX: Ownership check — prevent cross-school deletion confirmation page
        if ($student->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        // Use withCount for an efficient query to get counts of related data.
        $student->loadCount([
            'sessions',
            'studentFees',
            'attendances',
            'documents',
            'uploadedMarksheets',
            'homeworkSubmissions',
            'behaviorRecords',
            'transportAssignment',
            'hostelAllocation'
        ]);

        // Some counts require a more specific query
        $examMarksCount = \App\Models\ExamMark::where('student_id', $student->id)->count();

        // Create a summary array of data that will be deleted
        $deletionSummary = [
            'Academic Session Enrollments' => $student->sessions_count,
            'Fee Invoices' => $student->student_fees_count,
            'Attendance Records' => $student->attendances_count,
            'Uploaded Documents' => $student->documents_count,
            'Exam Marks Entries' => $examMarksCount,
            'Homework Submissions' => $student->homework_submissions_count,
            'Behavior Incidents' => $student->behavior_records_count,
            'Transport Assignment' => $student->transport_assignment_count,
            'Hostel Allocation' => $student->hostel_allocation_count,
            'Student Login Account' => $student->user ? 1 : 0,
        ];

        // Filter out items with a count of 0 to keep the summary clean
        $deletionSummary = array_filter($deletionSummary);

        return view('school.student.students.confirm-delete', compact('student', 'deletionSummary'));
    }

    /**
     * Remove the specified resource and all its associated data from storage.
     */
    public function destroy(Student $student)
    {
        // H-4 FIX: Ownership check — prevent cross-school permanent deletion
        if ($student->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        DB::beginTransaction();
        try {
            $studentName = $student->full_name;
            $user = $student->user;

            // 1. Delete the student record.
            // The `ON DELETE CASCADE` constraints in your database will automatically
            // delete most related records (fees, attendance, sessions, etc.).
            $student->delete();

            // 2. Manually delete the associated User login, if it exists.
            if ($user) {
                $user->delete();
            }

            DB::commit();

            return redirect()->route('school.students.index')->with('success', "Student '{$studentName}' and all associated data have been permanently deleted.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to delete student ID {$student->id}: " . $e->getMessage());
            return redirect()->back()->with('error', 'An error occurred while deleting the student. The action has been reversed.');
        }
    }

    /**
     * Handle bulk deletion of students.
     */
    public function bulkDelete(Request $request)
    {
        if (!Auth::user()->hasRole('school_admin')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized operation.'], 403);
        }

        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $schoolId = Auth::user()->school_id;
        $studentIds = $request->student_ids;

        try {
            DB::transaction(function () use ($studentIds, $schoolId) {
                $students = Student::whereIn('id', $studentIds)
                    ->where('school_id', $schoolId)
                    ->get();
                
                foreach ($students as $student) {
                    // Similar to the confirm-delete method, but skipping the view.
                    // Let's call the destroy method directly if possible, or replicate the logic.
                    // Here we will do soft/hard delete depending on your model configuration.
                    if ($student->photo) {
                        Storage::disk('public')->delete($student->photo);
                    }
                    if ($student->user) {
                        $student->user->delete();
                    }
                    $student->delete();
                }
            });

            return response()->json(['success' => true, 'message' => 'Selected students deleted successfully.']);
        } catch (\Exception $e) {
            Log::error("Bulk Delete Failed: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Exception occurred: ' . $e->getMessage()], 500);
        }
    }

    /**
     * BLOCKED: Bulk class/section editing is disabled.
     *
     * Changing a student's class mid-session via bulk edit corrupts attendance reports,
     * fee tracking, and exam data. Use the Promotion workflow (end of session) or
     * the Transfer workflow (mid-session) instead.
     */
    public function bulkEdit(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Bulk class/section editing is disabled. Use "Promote Students" for end-of-session changes or "Transfer Student" for mid-session class changes. This protects attendance, fee, and exam data integrity.'
        ], 403);
    }

    /**
     * Parses the newly saved admission number and advances the school's
     * admission_no_config counter if necessary. This handles both auto-generated
     * and manually entered numbers.
     */
    // Admission-counter syncing now lives in App\Services\Student\StudentAdmissionService.
}
