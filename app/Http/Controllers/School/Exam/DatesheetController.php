<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\DatesheetPublication;
use App\Models\Exam;
use App\Services\DatesheetService;
use App\Support\AcademicContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Datesheet Manager — the publishable view over `ExamSchedule`.
 *
 * Nothing here stores a timetable. The schedule screen owns the dates; this
 * screen lays them out, checks the sheet is complete, renders the PDF and
 * records the release ({@see DatesheetPublication}).
 */
class DatesheetController extends Controller
{
    public function __construct(private readonly DatesheetService $service)
    {
    }

    /** Every exam in the working session with its datesheet status. */
    public function index(Request $request): View
    {
        $showAll = $request->query('session') === 'all';

        $exams = Exam::with(['academicSession', 'classes', 'datesheetPublications.schoolClass'])
            ->when(!$showAll, fn ($q) => $q->forSession(AcademicContext::effectiveId()))
            ->latest('start_date')
            ->get();

        return view('school.exams.datesheet.index', compact('exams', 'showAll'));
    }

    /** Per-class preview, readiness and the publish controls for one exam. */
    public function show(Exam $exam): View
    {
        $classes = $this->service->classesInScope($exam);

        $grids = $classes->map(fn ($class) => [
            'class'       => $class,
            'rows'        => $this->service->rows($exam, (int) $class->id),
            'readiness'   => $this->service->readiness($exam, (int) $class->id),
            'publication' => $exam->datesheetPublications->firstWhere('school_class_id', $class->id),
        ]);

        $combined = $exam->datesheetPublications->firstWhere('school_class_id', null);

        return view('school.exams.datesheet.show', compact('exam', 'grids', 'combined'));
    }

    /**
     * Printable HTML, or a PDF with `?format=pdf`. `?class_id=` limits it to one
     * class; omitted renders the combined notice-board sheet.
     */
    public function print(Request $request, Exam $exam)
    {
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;

        if ($classId && !$exam->appliesToClass($classId)) {
            abort(404);
        }

        if ($request->get('format') !== 'pdf') {
            return response($this->service->renderHtml($exam, $classId));
        }

        $name = 'Datesheet - ' . preg_replace('/[^A-Za-z0-9\- ]/', '', $exam->name) . '.pdf';

        return response($this->service->renderPdf($exam, $classId))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $name . '"');
    }

    /**
     * Release the datesheet. `class_id` empty = one combined sheet for every
     * class in scope; otherwise that class alone.
     *
     * Return type covers both branches — a bare `RedirectResponse` hint 500s the
     * moment this is called from a drawer/AJAX context.
     */
    public function publish(Request $request, Exam $exam): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'class_id'         => 'nullable|integer',
            'notes'            => 'nullable|string|max:500',
            'notify'           => 'sometimes|boolean',
            'acknowledge_gaps' => 'sometimes|boolean',
        ]);

        $classId = $validated['class_id'] ?? null;

        if ($classId && !$exam->appliesToClass((int) $classId)) {
            return $this->respond($request, false, 'That ' . term('class', lower: true) . ' is not in this exam\'s scope.');
        }

        $result = $this->service->publish(
            $exam,
            $classId ? (int) $classId : null,
            $validated['notes'] ?? null,
            $request->boolean('notify'),
            Auth::user(),
            $request->boolean('acknowledge_gaps')
        );

        $message = $result['message'];
        if ($result['ok'] && ($result['notified'] ?? 0) > 0) {
            $message .= ' ' . $result['notified'] . ' parent(s) notified.';
        }

        return $this->respond($request, $result['ok'], $message);
    }

    /** Retract a published datesheet — the row and its stored PDF both go. */
    public function withdraw(Exam $exam, DatesheetPublication $publication): RedirectResponse|JsonResponse
    {
        if ($publication->exam_id !== $exam->id) {
            abort(404);
        }

        $this->service->withdraw($publication);

        return $this->respond(request(), true, 'Datesheet withdrawn. Parents can no longer see it.');
    }

    private function respond(Request $request, bool $ok, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $message);
    }
}
