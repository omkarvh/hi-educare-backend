<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Exam;
use App\Models\Student;
use App\Services\AdmitCardFallbackService;
use App\Services\AdmitCardRenderer;
use App\Support\AcademicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Per-exam Admit Card release, lock and design configuration.
 */
class ExamAdmitCardSettingController extends Controller
{
    public function __construct(private AdmitCardFallbackService $templates)
    {
    }

    public function edit(Exam $exam): View
    {
        $setting = $exam->admitCardSetting; // may be null (legacy = released, no lock)

        // The design picker. resolveSchoolDefault() provisions the classic design
        // on first visit, so the dropdown is never empty and the "Edit this design"
        // link always points at something real.
        $defaultTemplate = $this->templates->resolveSchoolDefault(auth()->user()->school);
        $templates = Certificate::admitCards()->orderBy('name')->get();

        // Which design "Edit this design" should open: the exam's own choice when
        // it has one, otherwise the school default it will actually print with.
        $editableTemplate = $setting?->template_id
            ? $templates->firstWhere('id', $setting->template_id) ?? $defaultTemplate
            : $defaultTemplate;

        return view('school.exams.admit_cards.settings', compact(
            'exam', 'setting', 'templates', 'defaultTemplate', 'editableTemplate'
        ));
    }

    /**
     * Render the chosen design against a real student so the admin can see what
     * the card will look like before releasing it to 400 parents.
     *
     * Deliberately bypasses the release/fee/hold gate: this is the office looking
     * at its own layout, not a student collecting a card. It also accepts an
     * unsaved `template_id` from the picker, so you can compare designs without
     * committing to one first.
     */
    public function preview(Request $request, Exam $exam): View|RedirectResponse
    {
        $request->validate(['template_id' => 'nullable|exists:certificates,id']);

        // Any class that actually has a timetable for this exam — an admit card
        // with no schedule tells you nothing about the design.
        $scheduledClassId = $exam->schedules()->orderBy('exam_date')->value('school_class_id');

        if (!$scheduledClassId) {
            return back()->with('error', 'Add an exam schedule first — a preview with no timetable would not show you much.');
        }

        $sessionId = AcademicContext::effectiveId()
            ?? optional(auth()->user()->school->currentSession())->id;

        $enr = Student::ENROLLMENT_ALIAS;
        $student = Student::onRegister($sessionId)
            ->where("{$enr}.school_class_id", $scheduledClassId)
            ->with(['school', 'currentSession.schoolClass', 'currentSession.section'])
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->first();

        if (!$student) {
            return back()->with('error', 'No students are enrolled in the ' . term('class', lower: true) . ' this exam is scheduled for, so there is nobody to preview with.');
        }

        $schedule = $exam->schedules()
            ->with('subject')
            ->where('school_class_id', $scheduledClassId)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        $setting = $exam->admitCardSetting;

        // An explicitly requested design wins, so the picker can preview a choice
        // that has not been saved yet.
        $template = $request->filled('template_id')
            ? Certificate::findOrFail($request->input('template_id'))
            : $this->templates->resolveTemplate(auth()->user()->school, $setting);

        $enrolment = $student->sessions()
            ->where('academic_session_id', $sessionId)
            ->with(['schoolClass', 'section'])
            ->first();

        $card = app(AdmitCardRenderer::class)->render(
            $template->content,
            $student,
            $exam,
            $setting,
            $schedule,
            [
                'class_name'   => optional(optional($enrolment)->schoolClass)->name,
                'section_name' => optional(optional($enrolment)->section)->name,
            ]
        );

        return view('school.exams.admit_cards.rendered', [
            'cards'       => [$card],
            'title'       => 'Preview — ' . $template->name,
            'previewNote' => 'Preview of "' . $template->name . '" using ' . $student->full_name
                . '. Release rules and fee locks are ignored here.',
        ]);
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $validated = $request->validate([
            'template_id'            => 'nullable|exists:certificates,id',
            'set_as_school_default'  => 'sometimes|boolean',
            'is_released'        => 'sometimes|boolean',
            'release_from'       => 'nullable|date',
            'available_until'    => 'nullable|date|after_or_equal:release_from',
            'fee_lock_mode'      => 'required|in:off,soft,hard',
            'max_allowed_due'    => 'nullable|numeric|min:0',
            'instructions'       => 'nullable|string',
            'reporting_time'     => 'nullable|string|max:255',
            'exam_centre'        => 'nullable|string|max:255',
            'show_photo'         => 'sometimes|boolean',
            'show_signature'     => 'sometimes|boolean',
            'principal_name'     => 'nullable|string|max:255',
            'controller_name'    => 'nullable|string|max:255',
            'hall_ticket_prefix' => 'nullable|string|max:50',
        ]);

        $exam->admitCardSetting()->updateOrCreate(
            ['exam_id' => $exam->id],
            [
                // Null = follow the school default, which is the point of the
                // blank first option in the design picker.
                'template_id'        => $validated['template_id'] ?? null,
                'is_released'        => $request->boolean('is_released'),
                'release_from'       => $validated['release_from'] ?? null,
                'available_until'    => $validated['available_until'] ?? null,
                'fee_lock_mode'      => $validated['fee_lock_mode'],
                'max_allowed_due'    => $validated['fee_lock_mode'] === 'off' ? null : ($validated['max_allowed_due'] ?? 0),
                'instructions'       => $validated['instructions'] ?? null,
                'reporting_time'     => $validated['reporting_time'] ?? null,
                'exam_centre'        => $validated['exam_centre'] ?? null,
                'show_photo'         => $request->boolean('show_photo'),
                'show_signature'     => $request->boolean('show_signature'),
                'principal_name'     => $validated['principal_name'] ?? null,
                'controller_name'    => $validated['controller_name'] ?? null,
                'hall_ticket_prefix' => $validated['hall_ticket_prefix'] ?? null,
            ]
        );

        $message = 'Admit card settings saved for "' . $exam->name . '".';

        // "Also make this the school default" only means something when a design
        // was actually picked — with the blank option selected there is nothing to
        // promote, and silently keeping the old default is the honest outcome.
        if ($request->boolean('set_as_school_default') && !empty($validated['template_id'])) {
            $school = auth()->user()->school;
            $school->admit_card_template_id = $validated['template_id'];
            $school->save();

            $message .= ' It is now the school default design.';
        }

        return redirect()
            ->route('school.exams.admit-card-settings.edit', $exam)
            ->with('success', $message);
    }
}
