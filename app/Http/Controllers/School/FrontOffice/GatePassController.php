<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\GatePass;
use App\Models\GatePassReason;
use App\Models\Student;
use App\Services\BrandingService;
use App\Services\GatePass\GatePassDefaultsService;
use App\Services\GatePass\GatePassService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

/**
 * Gate passes — student mid-day exits and staff short leave.
 * See docs/gate-pass-module-plan.md. P1 = office-issued passes end to end.
 */
class GatePassController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function __construct(
        private readonly GatePassDefaultsService $defaults,
        private readonly GatePassService $passes,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('frontoffice.gatepass.view');

        if ($request->ajax()) {
            return $this->table($request);
        }

        // First visit installs the school's policy + reason catalogue. Idempotent, and
        // cheap after the first call (two existence checks).
        if ($schoolId = (int) auth()->user()->school_id) {
            $this->defaults->install($schoolId);
        }

        return view('school.front-office.gate-passes.index', [
            'showAll' => $request->query('session') === 'all',
            'status' => $request->query('status'),
            'statuses' => GatePass::STATUSES,
            'counts' => $this->boardCounts(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('frontoffice.gatepass.manage');

        $schoolId = (int) auth()->user()->school_id;
        $this->defaults->install($schoolId);

        return view('school.front-office.gate-passes.create', [
            'settings' => $this->defaults->settingsFor($schoolId),
            'reasons' => GatePassReason::active()->for(GatePassReason::APPLIES_STUDENT)->ordered()->get(),
            'effects' => GatePass::EFFECTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.manage');

        $schoolId = (int) auth()->user()->school_id;
        $settings = $this->defaults->settingsFor($schoolId);

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'reason_id' => ['nullable', 'integer', 'exists:gate_pass_reasons,id'],
            'reason_text' => ['nullable', 'string', 'max:255'],
            'exit_expected_at' => ['nullable', 'date'],
            'is_return_expected' => ['nullable', 'boolean'],
            'return_expected_at' => ['nullable', 'date', 'after:exit_expected_at'],
            'escort_name' => ['required', 'string', 'max:255'],
            'escort_relation' => ['required', 'string', 'max:60'],
            'escort_phone' => ['required', 'string', 'max:20'],
            'escort_id_proof' => [$settings->require_escort_id ? 'required' : 'nullable', 'string', 'max:255'],
            // Either an uploaded/captured file or base64 from a camera widget satisfies the
            // photo requirement, so it is enforced on the file field only when no data URL
            // came through.
            'escort_photo' => [
                $settings->require_escort_photo && ! $request->filled('escort_photo_data') ? 'required' : 'nullable',
                'image', 'mimes:jpeg,png,jpg', 'max:2048',
            ],
            'escort_photo_data' => ['nullable', 'string'],
            'attendance_effect' => ['nullable', 'string', 'in:' . implode(',', array_keys(GatePass::EFFECTS))],
            'gate_name' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['pass_type'] = GatePass::TYPE_STUDENT_EXIT;
        $validated['source'] = 'office';
        $validated['escort_photo'] = $this->storeEscortPhoto($request);

        $pass = $this->passes->issue($validated, $request->user());

        return redirect()
            ->route('school.front-office.gate-passes.show', $pass)
            ->with('success', "Gate pass {$pass->pass_no} issued.");
    }

    public function show(GatePass $gatePass): View
    {
        Gate::authorize('frontoffice.gatepass.view');

        $gatePass->load([
            'student', 'staff.user', 'reason', 'schoolClass', 'section',
            'requestedBy', 'approvedBy', 'gateOutBy', 'gateInBy', 'events.actor',
        ]);

        return view('school.front-office.gate-passes.show', compact('gatePass'));
    }

    /**
     * The printable A4 document. Carries a QR of the pass's verify token so the gate can
     * confirm it against the record rather than reading it off the paper.
     */
    public function pass(GatePass $gatePass, BrandingService $branding): View
    {
        Gate::authorize('frontoffice.gatepass.view');

        $gatePass->load(['student', 'staff.user', 'reason', 'schoolClass', 'section', 'approvedBy', 'requestedBy']);

        $school = $gatePass->school ?? auth()->user()->school;

        return view('school.front-office.gate-passes.pass', [
            'gatePass' => $gatePass,
            'school' => $school,
            // Print picks up the school's own brand colour rather than a hardcoded blue.
            'brand' => $branding->resolveCached($school)['colors'] ?? [],
        ]);
    }

    public function approve(GatePass $gatePass, Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.approve');

        $this->passes->approve($gatePass, $request->user());

        return back()->with('success', 'Gate pass approved.');
    }

    public function reject(GatePass $gatePass, Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.approve');

        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:255']]);
        $this->passes->reject($gatePass, $request->user(), $data['rejection_reason']);

        return back()->with('success', 'Gate pass rejected.');
    }

    public function cancel(GatePass $gatePass, Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.manage');

        $this->passes->cancel($gatePass, $request->user(), $request->input('reason'));

        return back()->with('success', 'Gate pass cancelled.');
    }

    /**
     * The child actually left. This is the transition that revises attendance.
     */
    public function markOut(GatePass $gatePass, Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.verify');

        if (! $gatePass->canGoOut()) {
            return back()->with('error', 'This pass is not approved for exit.');
        }

        $this->passes->markOut($gatePass, $request->user(), [
            'gate' => $request->input('gate_name', $gatePass->gate_name),
        ]);

        return back()->with('success', 'Marked out at the gate.');
    }

    public function markIn(GatePass $gatePass, Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.gatepass.verify');

        if (! $gatePass->canComeBack()) {
            return back()->with('error', 'This pass is not currently out.');
        }

        $this->passes->markIn($gatePass, $request->user());

        return back()->with('success', 'Marked back in.');
    }

    /**
     * Select2 source for the student picker. Roster-scoped — never a raw
     * student_session.status filter.
     */
    public function searchStudents(Request $request): JsonResponse
    {
        Gate::authorize('frontoffice.gatepass.manage');

        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $students = Student::onRoster()
            ->where(function ($q) use ($term) {
                $q->where('students.first_name', 'like', "%{$term}%")
                    ->orWhere('students.last_name', 'like', "%{$term}%")
                    ->orWhere('students.admission_no', 'like', "%{$term}%");
            })
            ->select('students.*')
            ->with('currentSession.schoolClass:id,name', 'currentSession.section:id,name')
            ->limit(15)
            ->get();

        return response()->json([
            'results' => $students->map(function (Student $s) {
                // Class/section live on the enrolment row, not on the student.
                $enrolment = $s->currentSession;
                $klass = trim(($enrolment?->schoolClass?->name ?? '') . ' ' . ($enrolment?->section?->name ?? ''));

                return [
                    'id' => $s->id,
                    'text' => trim($s->full_name . ' (' . $s->admission_no . ')' . ($klass !== '' ? ' — ' . $klass : '')),
                ];
            })->values(),
        ]);
    }

    // --------------------------------------------------------------------- internals

    /**
     * Today's board — the three numbers the front desk actually watches.
     */
    private function boardCounts(): array
    {
        return [
            'pending' => GatePass::where('status', GatePass::STATUS_PENDING)->count(),
            'approved' => GatePass::where('status', GatePass::STATUS_APPROVED)->count(),
            'out' => GatePass::where('status', GatePass::STATUS_OUT)->count(),
            'today' => GatePass::forDate(now()->toDateString())->count(),
        ];
    }

    /**
     * Camera capture wins over file upload, matching the visitor-log flow.
     */
    private function storeEscortPhoto(Request $request): ?string
    {
        if ($request->filled('escort_photo_data')) {
            $raw = $request->input('escort_photo_data');
            $raw = str_replace(['data:image/png;base64,', ' '], ['', '+'], $raw);
            $binary = base64_decode($raw, true);

            if ($binary === false) {
                return null;
            }

            $filename = 'gate_pass_photos/' . Str::uuid() . '.png';
            Storage::disk('public')->put($filename, $binary);

            return $filename;
        }

        if ($request->hasFile('escort_photo')) {
            return $request->file('escort_photo')->store('gate_pass_photos', 'public');
        }

        return null;
    }

    private function table(Request $request): JsonResponse
    {
        $query = GatePass::query()
            ->with([
                'student:id,first_name,middle_name,last_name',
                'staff:id,user_id', 'staff.user:id,name',
                'reason:id,name', 'schoolClass:id,name', 'section:id,name',
            ])
            ->select('gate_passes.*')
            ->latest('gate_passes.id');

        if ($window = $this->sessionWindow($request)) {
            $query->whereBetween('exit_expected_at', $window);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('subject', function (GatePass $pass) {
                $name = e($pass->subjectName());
                $meta = $pass->isStudentPass()
                    ? trim(($pass->schoolClass?->name ?? '') . ' ' . ($pass->section?->name ?? ''))
                    : GatePass::TYPES[$pass->pass_type] ?? '';

                return $name . ($meta !== '' ? '<br><small class="text-muted">' . e($meta) . '</small>' : '');
            })
            ->addColumn('reason_label', fn (GatePass $pass) => e($pass->reasonLabel()))
            ->editColumn('exit_expected_at', function (GatePass $pass) {
                $actual = $pass->gate_out_at;

                return $actual
                    ? '<span class="text-nowrap">' . $actual->format('d M, h:i A') . '</span>'
                    : '<span class="text-muted text-nowrap">' . ($pass->exit_expected_at?->format('d M, h:i A') ?? '—') . '</span>';
            })
            ->addColumn('back_at', fn (GatePass $pass) => $pass->gate_in_at
                ? '<span class="text-nowrap">' . $pass->gate_in_at->format('h:i A') . '</span>'
                : '<span class="text-muted">—</span>')
            ->addColumn('status_chip', fn (GatePass $pass) => '<span class="badge badge-' . $pass->statusColor() . '">' . e($pass->statusLabel()) . '</span>')
            ->addColumn('actions', fn (GatePass $pass) => $this->rowActions($pass))
            ->rawColumns(['subject', 'exit_expected_at', 'back_at', 'status_chip', 'actions'])
            ->make(true);
    }

    private function rowActions(GatePass $pass): string
    {
        $show = route('school.front-office.gate-passes.show', $pass);
        $html = '<a href="' . $show . '" class="btn btn-xs btn-info mr-1" title="View"><i class="fas fa-eye"></i></a>';

        if ($pass->canGoOut() && Gate::allows('frontoffice.gatepass.verify')) {
            $html .= $this->inlineForm(
                route('school.front-office.gate-passes.mark-out', $pass),
                'btn-primary',
                'fa-sign-out-alt',
                'Mark out',
                'Mark this person as having left the campus?'
            );
        }

        if ($pass->canComeBack() && Gate::allows('frontoffice.gatepass.verify')) {
            $html .= $this->inlineForm(
                route('school.front-office.gate-passes.mark-in', $pass),
                'btn-success',
                'fa-sign-in-alt',
                'Mark back in',
                'Mark this person as back on campus?'
            );
        }

        return $html;
    }

    private function inlineForm(string $action, string $btnClass, string $icon, string $title, string $confirm): string
    {
        return '<form action="' . $action . '" method="POST" class="d-inline">'
            . csrf_field()
            . '<button type="submit" class="btn btn-xs ' . $btnClass . ' mr-1" title="' . e($title) . '"'
            . ' onclick="return confirm(\'' . e($confirm) . '\')"><i class="fas ' . $icon . '"></i></button>'
            . '</form>';
    }
}
