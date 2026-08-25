<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\CampusWorker;
use App\Models\CampusWorkerLog;
use App\Models\School;
use App\Services\BrandingService;
use App\Services\SequentialNumberService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

/**
 * Campus Workers — the register of contract / third-party people.
 * See docs/campus-workers-plan.md. W1 = register + badge; gate scanning is W2.
 */
class CampusWorkerController extends Controller
{
    public function __construct(private readonly SequentialNumberService $numbers) {}

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('frontoffice.worker.view');

        if ($request->ajax()) {
            return $this->table($request);
        }

        return view('school.front-office.campus-workers.index', [
            'filter' => $request->query('filter'),
            'counts' => $this->counts(),
        ]);
    }

    /**
     * The in/out log — who was on site, when, and for how long.
     *
     * Separate from the register because it answers a different question: the register is
     * "who may come in", this is "who actually did". It is also the sheet a school hands
     * the agency at the end of the month.
     */
    public function logs(Request $request): View|JsonResponse
    {
        Gate::authorize('frontoffice.worker.view');

        $date = $request->query('date', now()->toDateString());

        if ($request->ajax()) {
            return $this->logsTable($request, $date);
        }

        $rows = CampusWorkerLog::forDate($date)->get();

        return view('school.front-office.campus-workers.logs', [
            'date' => $date,
            'onCampus' => $request->query('on_campus') === '1',
            'summary' => [
                'total' => $rows->count(),
                'on_campus' => $rows->where('out_at', null)->whereNotNull('in_at')->count(),
                'hours' => round($rows->sum(fn ($r) => $r->minutesOnSite() ?? 0) / 60, 1),
            ],
        ]);
    }

    private function logsTable(Request $request, string $date): JsonResponse
    {
        $query = CampusWorkerLog::query()
            ->with('worker:id,name,category,agency_name,worker_code')
            ->forDate($date)
            ->select('campus_worker_logs.*')
            ->orderByDesc('in_at');

        if ($request->query('on_campus') === '1') {
            $query->onCampus();
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('who', function (CampusWorkerLog $l) {
                $w = $l->worker;
                $sub = trim(($w?->categoryLabel() ?? '') . ($w?->agency_name ? ' · ' . $w->agency_name : ''));

                return e($w?->name ?? 'Removed worker')
                    . ($sub !== '' ? '<br><small class="text-muted">' . e($sub) . '</small>' : '');
            })
            ->addColumn('code', fn (CampusWorkerLog $l) => e($l->worker?->worker_code ?? '—'))
            ->addColumn('in_time', fn (CampusWorkerLog $l) => $l->in_at
                ? '<span class="text-nowrap">' . $l->in_at->format('h:i A') . '</span>'
                : '<span class="text-muted">—</span>')
            ->addColumn('out_time', fn (CampusWorkerLog $l) => $l->out_at
                ? '<span class="text-nowrap">' . $l->out_at->format('h:i A') . '</span>'
                : '<span class="badge badge-primary">On campus</span>')
            ->addColumn('duration', function (CampusWorkerLog $l) {
                $mins = $l->minutesOnSite();
                if ($mins === null) {
                    return '<span class="text-muted">—</span>';
                }

                return '<span class="text-nowrap">' . intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm</span>';
            })
            ->addColumn('where', fn (CampusWorkerLog $l) => e($l->gate_name ?: '—')
                . '<br><small class="text-muted">' . e(str_replace('_', ' ', (string) $l->source)) . '</small>')
            ->rawColumns(['who', 'in_time', 'out_time', 'duration', 'where'])
            ->make(true);
    }

    public function create(): View
    {
        Gate::authorize('frontoffice.worker.manage');

        return view('school.front-office.campus-workers.create', [
            'categories' => CampusWorker::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('frontoffice.worker.manage');

        $validated = $this->validated($request);

        $worker = new CampusWorker($validated);
        $worker->school_id = (int) auth()->user()->school_id;
        $worker->worker_code = $this->nextCode($worker->school_id);
        $worker->verify_token = Str::random(32);
        $worker->photo = $this->storeUpload($request, 'photo', 'campus_worker_photos');
        $worker->police_document = $this->storeUpload($request, 'police_document', 'campus_worker_docs');
        $worker->save();

        return redirect()
            ->route('school.front-office.campus-workers.index')
            ->with('success', "{$worker->name} registered as {$worker->worker_code}.");
    }

    public function edit(CampusWorker $campusWorker): View
    {
        Gate::authorize('frontoffice.worker.manage');

        return view('school.front-office.campus-workers.edit', [
            'worker' => $campusWorker,
            'categories' => CampusWorker::CATEGORIES,
        ]);
    }

    public function update(Request $request, CampusWorker $campusWorker): RedirectResponse
    {
        Gate::authorize('frontoffice.worker.manage');

        $validated = $this->validated($request, $campusWorker);

        if ($photo = $this->storeUpload($request, 'photo', 'campus_worker_photos')) {
            $this->deleteFile($campusWorker->photo);
            $validated['photo'] = $photo;
        }

        if ($doc = $this->storeUpload($request, 'police_document', 'campus_worker_docs')) {
            $this->deleteFile($campusWorker->police_document);
            $validated['police_document'] = $doc;
        }

        $campusWorker->update($validated);

        return redirect()
            ->route('school.front-office.campus-workers.index')
            ->with('success', "{$campusWorker->name} updated.");
    }

    /**
     * Block / unblock rather than delete. A worker who was on campus has log rows and a
     * history worth keeping — removing the person would orphan the record of who was here.
     */
    public function toggleBlock(CampusWorker $campusWorker): RedirectResponse
    {
        Gate::authorize('frontoffice.worker.manage');

        $blocking = ! $campusWorker->isBlocked();
        $campusWorker->update([
            'status' => $blocking ? CampusWorker::STATUS_BLOCKED : CampusWorker::STATUS_ACTIVE,
        ]);

        return back()->with(
            'success',
            $blocking
                ? "{$campusWorker->name} blocked — the gate will now refuse this badge."
                : "{$campusWorker->name} unblocked."
        );
    }

    /** Printable badge with the QR the gate scans. */
    public function badge(CampusWorker $campusWorker, BrandingService $branding): View
    {
        Gate::authorize('frontoffice.worker.view');

        $school = School::withoutGlobalScopes()->find($campusWorker->school_id);

        return view('school.front-office.campus-workers.badge', [
            'worker' => $campusWorker,
            'school' => $school,
            'brand' => $branding->resolveCached($school)['colors'] ?? [],
        ]);
    }

    // --------------------------------------------------------------------- internals

    /**
     * A photo is required for anyone here longer than a single day: a badge with no photo
     * verifies nothing at the gate. A one-off worker escorted in for an afternoon is a
     * fair exception.
     */
    private function validated(Request $request, ?CampusWorker $existing = null): array
    {
        $multiDay = $request->input('valid_from') !== $request->input('valid_to');
        $hasPhoto = $existing?->photo || $request->hasFile('photo');

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'category' => ['required', 'string', 'max:40'],
            'agency_name' => ['nullable', 'string', 'max:255'],
            'agency_contact' => ['nullable', 'string', 'max:20'],
            'id_proof' => ['nullable', 'string', 'max:255'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['required', 'date', 'after_or_equal:valid_from'],
            'police_verified' => ['nullable', 'boolean'],
            'police_verified_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'photo' => [$multiDay && ! $hasPhoto ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'police_document' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:4096'],
        ], [
            'photo.required' => 'A photo is required for a worker coming for more than one day — the badge has to be checkable at the gate.',
        ]);
    }

    private function nextCode(int $schoolId): string
    {
        $school = School::withoutGlobalScopes()->findOrFail($schoolId);

        return $this->numbers->generate($school, 'CW', CampusWorker::class, 'worker_code');
    }

    private function storeUpload(Request $request, string $field, string $folder): ?string
    {
        return $request->hasFile($field)
            ? $request->file($field)->store($folder, 'public')
            : null;
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function counts(): array
    {
        return [
            'on_campus' => CampusWorkerLog::forDate()->onCampus()->count(),
            'active' => CampusWorker::admissibleToday()->count(),
            'expiring' => CampusWorker::active()
                ->whereBetween('valid_to', [now()->toDateString(), now()->addDays(7)->toDateString()])
                ->count(),
            'expired' => CampusWorker::active()->expired()->count(),
            'unverified' => CampusWorker::admissibleToday()->where('police_verified', false)->count(),
        ];
    }

    private function table(Request $request): JsonResponse
    {
        $query = CampusWorker::query()->select('campus_workers.*')->latest('campus_workers.id');

        match ($request->query('filter')) {
            // The fire-drill list: signed in today and not yet signed out.
            'on_campus' => $query->whereHas('todayLog', fn ($q) => $q->whereNotNull('in_at')->whereNull('out_at')),
            'expired' => $query->active()->expired(),
            'expiring' => $query->active()->whereBetween('valid_to', [now()->toDateString(), now()->addDays(7)->toDateString()]),
            'blocked' => $query->blocked(),
            'unverified' => $query->admissibleToday()->where('police_verified', false),
            'active' => $query->admissibleToday(),
            default => null,
        };

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('person', function (CampusWorker $w) {
                $sub = e($w->categoryLabel()) . ($w->agency_name ? ' · ' . e($w->agency_name) : '');

                return e($w->name) . '<br><small class="text-muted">' . $sub . '</small>';
            })
            ->addColumn('validity', function (CampusWorker $w) {
                if ($w->isSingleDay()) {
                    return '<span class="text-nowrap">' . $w->valid_from->format('d M Y') . '</span>'
                        . '<br><small class="text-muted">One day</small>';
                }

                $days = $w->daysRemaining();
                $note = $days !== null && $days >= 0 && $days <= 7
                    ? '<br><small class="text-warning">' . ($days === 0 ? 'Ends today' : "{$days} day(s) left") . '</small>'
                    : '';

                return '<span class="text-nowrap">' . $w->valid_from->format('d M') . ' – ' . $w->valid_to->format('d M Y') . '</span>' . $note;
            })
            ->addColumn('verified', fn (CampusWorker $w) => $w->police_verified
                ? '<span class="badge badge-success">Verified</span>'
                : '<span class="badge badge-warning" title="Police verification not recorded">Not verified</span>')
            ->addColumn('state', fn (CampusWorker $w) => '<span class="badge badge-' . $w->stateColor() . '">' . e($w->stateLabel()) . '</span>')
            ->addColumn('actions', fn (CampusWorker $w) => $this->rowActions($w))
            ->rawColumns(['person', 'validity', 'verified', 'state', 'actions'])
            ->make(true);
    }

    private function rowActions(CampusWorker $w): string
    {
        $html = '<a href="' . route('school.front-office.campus-workers.badge', $w) . '" target="_blank" class="btn btn-xs btn-info mr-1" title="Print badge"><i class="fas fa-id-badge"></i></a>';

        if (! Gate::allows('frontoffice.worker.manage')) {
            return $html;
        }

        $html .= '<a href="' . route('school.front-office.campus-workers.edit', $w) . '" class="btn btn-xs btn-primary mr-1" title="Edit"><i class="fas fa-edit"></i></a>';

        $blocking = ! $w->isBlocked();
        $html .= '<form action="' . route('school.front-office.campus-workers.toggle-block', $w) . '" method="POST" class="d-inline">'
            . csrf_field()
            . '<button type="submit" class="btn btn-xs ' . ($blocking ? 'btn-danger' : 'btn-success') . '"'
            . ' title="' . ($blocking ? 'Block' : 'Unblock') . '"'
            . ' onclick="return confirm(\'' . ($blocking ? 'Block this worker? The gate will refuse the badge.' : 'Unblock this worker?') . '\')">'
            . '<i class="fas ' . ($blocking ? 'fa-ban' : 'fa-undo') . '"></i></button></form>';

        return $html;
    }
}
