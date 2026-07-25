<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\OnboardingTemplateItem;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Onboarding\SchoolProvisioningServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OnboardingController extends Controller
{
    /**
     * Fallback class presets — only used when no onboarding template exists for the
     * school's region. The primary source is now the SuperAdmin-managed template
     * catalog (see resolvePresets() / SchoolProvisioningService).
     */
    private const CLASS_PRESETS = [
        'pre_primary' => [
            'label' => 'Pre-Primary',
            'icon' => 'fa-baby',
            'classes' => ['Nursery', 'LKG', 'UKG'],
        ],
        'cbse_primary' => [
            'label' => 'CBSE Primary (1-5)',
            'icon' => 'fa-school',
            'classes' => ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5'],
        ],
        'cbse_middle' => [
            'label' => 'CBSE Middle (6-8)',
            'icon' => 'fa-building',
            'classes' => ['Class 6', 'Class 7', 'Class 8'],
        ],
        'cbse_secondary' => [
            'label' => 'CBSE Secondary (9-10)',
            'icon' => 'fa-graduation-cap',
            'classes' => ['Class 9', 'Class 10'],
        ],
        'cbse_senior' => [
            'label' => 'CBSE Senior Sec. (11-12)',
            'icon' => 'fa-user-graduate',
            'classes' => ['Class 11', 'Class 12'],
        ],
        'primary' => [
            'label' => 'Primary (1-5)',
            'icon' => 'fa-chalkboard',
            'classes' => ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5'],
        ],
        'secondary' => [
            'label' => 'Secondary (6-10)',
            'icon' => 'fa-building-columns',
            'classes' => ['Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'],
        ],
        'senior_secondary' => [
            'label' => 'Senior Secondary (11-12)',
            'icon' => 'fa-award',
            'classes' => ['Class 11', 'Class 12'],
        ],
        'cbse_full' => [
            'label' => 'CBSE Full (1-12)',
            'icon' => 'fa-star',
            'classes' => ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10', 'Class 11', 'Class 12'],
        ],
        'full_k12' => [
            'label' => 'Full K-12 (Nursery-12)',
            'icon' => 'fa-layer-group',
            'classes' => ['Nursery', 'LKG', 'UKG', 'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10', 'Class 11', 'Class 12'],
        ],
        'icse' => [
            'label' => 'ICSE (1-10)',
            'icon' => 'fa-book-open',
            'classes' => ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'],
        ],
        'state_board' => [
            'label' => 'State Board (1-10)',
            'icon' => 'fa-landmark',
            'classes' => ['Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10'],
        ],
    ];

    /**
     * Fallback subject presets — only used when no onboarding template exists for the
     * school's region. Primary source is the SuperAdmin-managed template catalog.
     */
    private const SUBJECT_PRESETS = [
        'cbse_primary' => [
            'label' => 'CBSE Primary',
            'icon' => 'fa-school',
            'subjects' => ['English', 'Hindi', 'Mathematics', 'EVS (Environmental Studies)', 'General Knowledge', 'Computer Science', 'Physical Education', 'Art & Craft', 'Moral Science'],
        ],
        'cbse_middle' => [
            'label' => 'CBSE Middle School',
            'icon' => 'fa-building',
            'subjects' => ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Sanskrit', 'Computer Science', 'Physical Education', 'Art Education'],
        ],
        'cbse_secondary' => [
            'label' => 'CBSE Secondary (9-10)',
            'icon' => 'fa-graduation-cap',
            'subjects' => ['English', 'Hindi', 'Mathematics', 'Science', 'Social Science', 'Information Technology', 'Physical Education', 'Sanskrit'],
        ],
        'cbse_science' => [
            'label' => 'CBSE Science (11-12)',
            'icon' => 'fa-flask',
            'subjects' => ['English', 'Physics', 'Chemistry', 'Mathematics', 'Biology', 'Computer Science', 'Physical Education', 'Hindi'],
        ],
        'cbse_commerce' => [
            'label' => 'CBSE Commerce (11-12)',
            'icon' => 'fa-chart-line',
            'subjects' => ['English', 'Accountancy', 'Business Studies', 'Economics', 'Mathematics', 'Informatics Practices', 'Physical Education'],
        ],
        'cbse_humanities' => [
            'label' => 'CBSE Humanities (11-12)',
            'icon' => 'fa-book',
            'subjects' => ['English', 'History', 'Political Science', 'Geography', 'Economics', 'Psychology', 'Hindi', 'Physical Education'],
        ],
        'indian_standard' => [
            'label' => 'Indian Standard',
            'icon' => 'fa-flag',
            'subjects' => ['English', 'Hindi', 'Mathematics', 'Science', 'Social Studies', 'Computer Science', 'Physical Education', 'Art & Craft'],
        ],
        'arts_languages' => [
            'label' => 'Arts & Languages',
            'icon' => 'fa-palette',
            'subjects' => ['Drawing & Painting', 'Music (Vocal)', 'Music (Instrumental)', 'Dance', 'Drama', 'Sanskrit', 'French', 'German', 'Urdu'],
        ],
    ];

    /** The wizard's final (summary) step. */
    private const SUMMARY_STEP = 6;

    /**
     * Fallback grading scales — used when the school's region has no onboarding template.
     * The template catalog has supported grade_scale items all along (see
     * OnboardingTemplateItem::TYPE_GRADE_SCALE), and SchoolProvisioningService already knew how
     * to seed them; the wizard simply never surfaced them, so every self-serve school finished
     * onboarding with no grading scale at all.
     */
    private const GRADE_PRESETS = [
        'cbse_10' => [
            'label' => 'CBSE (A1–E2)',
            'icon' => 'fa-award',
            'bands' => [
                ['name' => 'A1', 'min' => 91, 'max' => 100, 'description' => 'Outstanding'],
                ['name' => 'A2', 'min' => 81, 'max' => 90,  'description' => 'Excellent'],
                ['name' => 'B1', 'min' => 71, 'max' => 80,  'description' => 'Very Good'],
                ['name' => 'B2', 'min' => 61, 'max' => 70,  'description' => 'Good'],
                ['name' => 'C1', 'min' => 51, 'max' => 60,  'description' => 'Fair'],
                ['name' => 'C2', 'min' => 41, 'max' => 50,  'description' => 'Average'],
                ['name' => 'D',  'min' => 33, 'max' => 40,  'description' => 'Needs Improvement'],
                ['name' => 'E',  'min' => 0,  'max' => 32,  'description' => 'Unsatisfactory'],
            ],
        ],
        'simple_letter' => [
            'label' => 'Simple Letter (A–F)',
            'icon' => 'fa-a',
            'bands' => [
                ['name' => 'A', 'min' => 90, 'max' => 100, 'description' => 'Excellent'],
                ['name' => 'B', 'min' => 80, 'max' => 89,  'description' => 'Very Good'],
                ['name' => 'C', 'min' => 70, 'max' => 79,  'description' => 'Good'],
                ['name' => 'D', 'min' => 60, 'max' => 69,  'description' => 'Satisfactory'],
                ['name' => 'E', 'min' => 40, 'max' => 59,  'description' => 'Pass'],
                ['name' => 'F', 'min' => 0,  'max' => 39,  'description' => 'Fail'],
            ],
        ],
        'pass_fail' => [
            'label' => 'Pass / Fail',
            'icon' => 'fa-check-double',
            'bands' => [
                ['name' => 'Pass', 'min' => 33, 'max' => 100, 'description' => 'Pass'],
                ['name' => 'Fail', 'min' => 0,  'max' => 32,  'description' => 'Fail'],
            ],
        ],
    ];

    /**
     * Fallback fee heads — same story as GRADE_PRESETS above.
     */
    private const FEE_PRESETS = [
        'core' => [
            'label' => 'Core Fees',
            'icon' => 'fa-receipt',
            'types' => ['Tuition Fee', 'Admission Fee', 'Examination Fee'],
        ],
        'facilities' => [
            'label' => 'Facilities',
            'icon' => 'fa-building',
            'types' => ['Library Fee', 'Laboratory Fee', 'Computer Lab Fee', 'Sports Fee'],
        ],
        'transport' => [
            'label' => 'Transport',
            'icon' => 'fa-bus',
            'types' => ['Transport Fee'],
        ],
        'misc' => [
            'label' => 'Other',
            'icon' => 'fa-ellipsis',
            'types' => ['Uniform Fee', 'Activity Fee', 'Late Fee'],
        ],
    ];

    /**
     * Show the onboarding wizard.
     */
    public function index()
    {
        $user = Auth::user();
        $school = $user->school;

        // If onboarding is already done, redirect to dashboard
        if ($school->onboarding_completed_at) {
            return redirect()->route('school.dashboard');
        }

        $state = [
            'hasSession' => $school->academicSessions()->where('is_current', true)->exists(),
            'hasClasses' => $school->schoolClasses()->exists(),
            'hasSubjects' => $school->subjects()->exists(),
            'hasEssentials' => $school->grades()->exists() || $school->feeTypes()->exists(),
            'school' => $school,
        ];

        // Resume on the first step that is not yet done.
        //
        // The old cascade was subtly broken: `hasSession && logo => 3` but
        // `hasSession && hasClasses => 4`, evaluated in that order. So a school that had a
        // session and classes but no logo jumped straight to step 4 and could never reach the
        // profile step again — it was silently skipped forever.
        $completed = [
            1 => $state['hasSession'],
            2 => (bool) $school->logo,
            3 => $state['hasClasses'],
            4 => $state['hasSubjects'],
            5 => $state['hasEssentials'],
        ];

        $startStep = self::SUMMARY_STEP;
        foreach ($completed as $step => $done) {
            if (! $done) {
                $startStep = $step;
                break;
            }
        }

        [$classPresets, $subjectPresets, $gradePresets, $feePresets] = $this->resolvePresets($school);

        return view('school.onboarding', [
            'school' => $school,
            'state' => $state,
            'startStep' => $startStep,
            'classPresets' => $classPresets,
            'subjectPresets' => $subjectPresets,
            'gradePresets' => $gradePresets,
            'feePresets' => $feePresets,
            'existingClasses' => $school->schoolClasses()->with('sections')->get(),
            'existingSubjects' => $school->subjects()->get(),
            'currentSession' => $school->academicSessions()->where('is_current', true)->first(),
            'checklist' => app(\App\Services\Onboarding\SetupChecklist::class)->for($school),
        ]);
    }

    /**
     * Build the wizard's preset chips from the region-aware onboarding template catalog,
     * falling back to the constants above per category when the catalog has nothing of that
     * type for the school's region.
     *
     * Grade scales and fee heads are new here. The catalog and SchoolProvisioningService have
     * supported both types since they were written, but this method only ever read
     * class_group and subject_group — so those items were authorable by a superadmin and
     * simply never shown to anyone.
     *
     * @return array{0:array<string,array>,1:array<string,array>,2:array<string,array>,3:array<string,array>}
     */
    private function resolvePresets($school): array
    {
        $templates = app(SchoolProvisioningServiceInterface::class)->templatesForSchool($school);

        $classPresets = [];
        $subjectPresets = [];
        $gradePresets = [];
        $feePresets = [];

        foreach ($templates as $template) {
            foreach ($template->items as $item) {
                $key = 'tpl' . $template->id . '_i' . $item->id;

                match ($item->type) {
                    OnboardingTemplateItem::TYPE_CLASS_GROUP => $classPresets[$key] = [
                        'label' => $item->label,
                        'icon' => $item->icon ?: 'fa-layer-group',
                        'classes' => array_values((array) ($item->payload['classes'] ?? [])),
                    ],
                    OnboardingTemplateItem::TYPE_SUBJECT_GROUP => $subjectPresets[$key] = [
                        'label' => $item->label,
                        'icon' => $item->icon ?: 'fa-book',
                        'subjects' => array_values((array) ($item->payload['subjects'] ?? [])),
                    ],
                    OnboardingTemplateItem::TYPE_GRADE_SCALE => $gradePresets[$key] = [
                        'label' => $item->label,
                        'icon' => $item->icon ?: 'fa-award',
                        'bands' => array_values((array) ($item->payload['bands'] ?? [])),
                    ],
                    OnboardingTemplateItem::TYPE_FEE_TYPE => $feePresets[$key] = [
                        'label' => $item->label,
                        'icon' => $item->icon ?: 'fa-receipt',
                        'types' => array_values((array) ($item->payload['types'] ?? [])),
                    ],
                    default => null,
                };
            }
        }

        return [
            $classPresets ?: self::CLASS_PRESETS,
            $subjectPresets ?: self::SUBJECT_PRESETS,
            $gradePresets ?: self::GRADE_PRESETS,
            $feePresets ?: self::FEE_PRESETS,
        ];
    }

    /**
     * AJAX: Save a single onboarding step.
     */
    public function saveStep(Request $request)
    {
        $user = Auth::user();
        $school = $user->school;
        $step = $request->input('step');

        try {
            return match ($step) {
                'session' => $this->saveSessionStep($request, $school),
                'profile' => $this->saveProfileStep($request, $school),
                'classes' => $this->saveClassesStep($request, $school),
                'subjects' => $this->saveSubjectsStep($request, $school),
                'essentials' => $this->saveEssentialsStep($request, $school),
                default => response()->json(['success' => false, 'message' => 'Unknown step.'], 422),
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Onboarding step failed.', ['step' => $step, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
        }
    }

    /**
     * Step 1: Save Academic Session.
     */
    private function saveSessionStep(Request $request, $school): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'session_name' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($request, $school) {
            // Set all existing sessions as not current
            $school->academicSessions()->update(['is_current' => false]);

            AcademicSession::create([
                'school_id' => $school->id,
                'name' => $request->session_name,
                'is_current' => true,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => "Academic session \"{$request->session_name}\" created successfully.",
        ]);
    }

    /**
     * Step 2: Save School Profile.
     */
    private function saveProfileStep(Request $request, $school): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:25',
            'principal_name' => 'nullable|string|max:255',
            'currency_symbol' => 'nullable|string|max:10',
            'currency_code' => 'nullable|string|max:10',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg,webp|max:2048',
        ]);

        $data = $request->only(['address', 'phone', 'principal_name', 'currency_symbol', 'currency_code']);

        if ($request->hasFile('logo')) {
            // Route both the write and the delete through Media, which resolves the configured
            // media disk. This used to hard-code Storage::disk('public') for the delete while
            // reading the logo back through Media::url(), so on a school whose media lives on
            // S3/R2 the delete silently targeted the wrong disk and old logos were orphaned.
            if ($school->logo) {
                \App\Support\Media::delete($school->logo);
            }

            $data['logo'] = \App\Support\Media::store($request->file('logo'), 'logos');
        }

        $school->update(array_filter($data, fn($v) => $v !== null && $v !== ''));

        return response()->json([
            'success' => true,
            'message' => 'School profile updated successfully.',
            'logo_url' => $school->fresh()->logo ? \App\Support\Media::url($school->fresh()->logo) : null,
        ]);
    }

    /**
     * Step 3: Save Classes & Sections.
     */
    private function saveClassesStep(Request $request, $school): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'classes' => 'required|array|min:1',
            'classes.*.name' => 'required|string|max:255',
            'classes.*.sections' => 'required|array|min:1',
            'classes.*.sections.*' => 'required|string|max:100',
        ]);

        $created = 0;

        DB::transaction(function () use ($request, $school, &$created) {
            foreach ($request->classes as $classData) {
                // Skip if class already exists
                $existingClass = $school->schoolClasses()->where('name', $classData['name'])->first();
                if ($existingClass) {
                    // Still add missing sections
                    foreach ($classData['sections'] as $sectionName) {
                        $existingClass->sections()->firstOrCreate([
                            'name' => $sectionName,
                            'school_id' => $school->id,
                        ]);
                    }
                    continue;
                }

                $class = SchoolClass::create([
                    'name' => $classData['name'],
                    'school_id' => $school->id,
                ]);

                foreach ($classData['sections'] as $sectionName) {
                    Section::create([
                        'name' => $sectionName,
                        'school_class_id' => $class->id,
                        'school_id' => $school->id,
                    ]);
                }

                $created++;
            }
        });

        $totalClasses = $school->schoolClasses()->count();

        return response()->json([
            'success' => true,
            'message' => "{$created} new class(es) created. Total: {$totalClasses}.",
            'total_classes' => $totalClasses,
        ]);
    }

    /**
     * Step 4: Save Subjects.
     */
    private function saveSubjectsStep(Request $request, $school): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'subjects' => 'required|array|min:1',
            'subjects.*' => 'required|string|max:255',
        ]);

        $created = 0;

        DB::transaction(function () use ($request, $school, &$created) {
            foreach ($request->subjects as $subjectName) {
                $existing = $school->subjects()->where('name', $subjectName)->exists();
                if (!$existing) {
                    Subject::create([
                        'name' => $subjectName,
                        'school_id' => $school->id,
                    ]);
                    $created++;
                }
            }
        });

        $totalSubjects = $school->subjects()->count();

        return response()->json([
            'success' => true,
            'message' => "{$created} new subject(s) created. Total: {$totalSubjects}.",
            'total_subjects' => $totalSubjects,
        ]);
    }

    /**
     * Step 5: Grading scale & fee heads.
     *
     * New. Both were already supported end-to-end by the template catalog and
     * SchoolProvisioningService — the wizard just never asked for them, so every self-serve
     * school landed on its dashboard unable to grade a report card or raise an invoice.
     */
    private function saveEssentialsStep(Request $request, $school): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'grades' => 'nullable|array',
            'grades.*.name' => 'required|string|max:50',
            'grades.*.min' => 'required|numeric|min:0|max:100',
            'grades.*.max' => 'required|numeric|min:0|max:100|gte:grades.*.min',
            'fee_types' => 'nullable|array',
            'fee_types.*' => 'required|string|max:255',
        ]);

        $provisioner = app(SchoolProvisioningServiceInterface::class);

        $grades = $provisioner->provisionGrades($school, $request->input('grades', []));
        $fees = $provisioner->provisionFeeTypes($school, $request->input('fee_types', []));

        return response()->json([
            'success' => true,
            'message' => 'Grading scale and fee heads saved.',
            'total_grades' => $school->grades()->count(),
            'total_fee_types' => $school->feeTypes()->count(),
        ]);
    }

    /**
     * Mark onboarding as complete.
     *
     * Guarded. This used to set onboarding_completed_at unconditionally, so a school could be
     * flagged "onboarded" with no session and no classes — and would then never be redirected
     * back into the wizard, because DashboardController keys that redirect off this very column.
     */
    public function complete()
    {
        $school = Auth::user()->school;
        $checklist = app(\App\Services\Onboarding\SetupChecklist::class);

        if (! $checklist->canComplete($school)) {
            $missing = collect($checklist->remaining($school))
                ->filter(fn ($i) => $i['required'])
                ->pluck('label')
                ->implode(', ');

            return response()->json([
                'success' => false,
                'message' => "Your school still needs: {$missing}.",
            ], 422);
        }

        $school->update(['onboarding_completed_at' => now()]);

        return response()->json([
            'success' => true,
            'redirect' => route('school.dashboard'),
        ]);
    }

    /**
     * Dismiss the wizard for now.
     *
     * Deliberately does NOT write onboarding_completed_at any more. Skipping used to set the
     * very column that means "fully set up", so an admin who clicked "Skip setup" was dropped
     * on an empty dashboard, told nothing, and could never get back into the wizard — while the
     * system believed their school was configured. Now it only silences the forced redirect;
     * the dashboard keeps offering a "finish setting up" checklist until the work is real.
     */
    public function skip()
    {
        $school = Auth::user()->school;
        $school->update(['onboarding_dismissed_at' => now()]);

        return redirect()->route('school.dashboard')
            ->with('info', 'No problem — you can finish setting up any time from the checklist on your dashboard.');
    }
}
