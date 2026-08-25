<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Engagement;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\GeneratedDocument;
use App\Models\ReadyTemplate;
use App\Models\Staff;
use App\Models\Student;
use App\Services\Engagement\EngagementGreetingService;
use App\Services\Engagement\EngagementRenderService;
use App\Traits\BuildsStudentCardPlaceholders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Birthday-card / festival-banner / pop-up designers for the Engagement module.
 *
 * These designs are stored as `Certificate` rows (type='engagement', category in
 * Certificate::ENGAGEMENT_CATEGORIES) so they reuse the canvas designer, the
 * thumbnail pipeline and the render engine — but they are kept OUT of the
 * Certificates / ID-card lists by the excludingEngagement() scope. The shared
 * designer blade is driven here via its optional override variables; nothing in
 * the certificate flow changes.
 */
class EngagementDesignController extends Controller
{
    use BuildsStudentCardPlaceholders;

    /** Category → human label. Phase 1 ships the first three. */
    public const CATEGORY_LABELS = [
        'birthday_card'   => 'Birthday Card',
        'festival_banner' => 'Festival Banner',
        'popup_card'      => 'Pop-up',
        'story_card'      => 'Story',
    ];

    /** Sensible default canvas size (mm) per category when starting from blank. */
    private const CATEGORY_SIZES = [
        'birthday_card'   => [105, 148],  // A6 portrait-ish greeting
        'festival_banner' => [190, 100],  // wide banner
        'popup_card'      => [120, 150],  // app pop-up
        'story_card'      => [108, 192],  // 9:16 story
    ];

    public function index(Request $request): View
    {
        $active = $request->get('category', 'all');
        $allowed = array_keys(self::CATEGORY_LABELS);

        $query = Certificate::engagement()->with('readyTemplate')->latest();
        if (in_array($active, $allowed, true)) {
            $query->where('category', $active);
        }
        $designs = $query->get();

        // Per-category counts for the filter tabs.
        $counts = Certificate::engagement()
            ->selectRaw('category, count(*) as c')
            ->groupBy('category')
            ->pluck('c', 'category');

        return view('school.engagement.designs.index', [
            'designs'        => $designs,
            'activeCategory' => $active,
            'counts'         => $counts,
            'labels'         => self::CATEGORY_LABELS,
        ]);
    }

    /**
     * Pick-a-design gallery for a category, or — when a specific design (or
     * 'scratch') is chosen — open the shared canvas designer for it.
     */
    public function create(Request $request): View
    {
        $category = $request->get('category', 'birthday_card');
        if (!array_key_exists($category, self::CATEGORY_LABELS)) {
            abort(404);
        }

        // A specific gallery design (or a blank canvas) → straight into the designer.
        if ($request->filled('template_id')) {
            if ($request->template_id === 'scratch') {
                return view('school.certificates.templates.designer', $this->designerArgs(null, $category));
            }

            $readyTemplate = ReadyTemplate::whereKey($request->template_id)
                ->whereIn('category', Certificate::ENGAGEMENT_CATEGORIES)
                ->first();

            if ($readyTemplate) {
                return view('school.certificates.templates.designer', $this->designerArgs(
                    certificateTemplate: null,
                    category: $readyTemplate->category,
                    readyTemplate: $readyTemplate,
                ));
            }
        }

        // Otherwise show the gallery of ready designs for this category — schools
        // pick a design, they don't start from a blank canvas.
        $gallery = ReadyTemplate::where('category', $category)
            ->whereIn('category', Certificate::ENGAGEMENT_CATEGORIES)
            ->orderBy('name')
            ->get();

        return view('school.engagement.designs.create', [
            'category' => $category,
            'label'    => self::CATEGORY_LABELS[$category],
            'labels'   => self::CATEGORY_LABELS,
            'gallery'  => $gallery,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $data = $this->payloadToRow($validated);
        // school_id is auto-assigned by the BelongsToSchool trait on create.
        if ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            $data['thumbnail_path'] = $path;
        }

        Certificate::create($data);

        return redirect()
            ->route('school.engagement.designs.index', ['category' => $data['category']])
            ->with('success', self::CATEGORY_LABELS[$data['category']] . ' design saved.');
    }

    public function edit(Certificate $design): View
    {
        $this->guardEngagement($design);

        return view('school.certificates.templates.designer', $this->designerArgs(
            certificateTemplate: $design,
            category: $design->category,
        ));
    }

    public function update(Request $request, Certificate $design): RedirectResponse
    {
        $this->guardEngagement($design);
        $validated = $this->validatePayload($request);

        $data = $this->payloadToRow($validated);
        // Never let an update move a design out of the engagement categories or
        // flip its type/editor.
        unset($data['type'], $data['editor_type']);

        if ($request->boolean('remove_thumbnail') && $design->thumbnail_path) {
            Storage::disk('public')->delete($design->thumbnail_path);
            $data['thumbnail_path'] = null;
        } elseif ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            if ($design->thumbnail_path) {
                Storage::disk('public')->delete($design->thumbnail_path);
            }
            $data['thumbnail_path'] = $path;
        }

        $design->update($data);

        return redirect()
            ->route('school.engagement.designs.index', ['category' => $design->category])
            ->with('success', 'Design updated.');
    }

    public function destroy(Certificate $design): RedirectResponse
    {
        $this->guardEngagement($design);

        if ($design->thumbnail_path) {
            Storage::disk('public')->delete($design->thumbnail_path);
        }
        $category = $design->category;
        $design->delete();

        return redirect()
            ->route('school.engagement.designs.index', ['category' => $category])
            ->with('success', 'Design deleted.');
    }

    /**
     * Preview page: render the design with a real student (birthday) or with
     * festival details, and offer a PNG download.
     */
    public function preview(Request $request, Certificate $design): View
    {
        $this->guardEngagement($design);

        $students = collect();
        $student = null;
        $staff = null;
        // 'student' shows a picker, 'staff' shows a single fixed subject.
        $subjectMode = 'none';

        if ($design->category === 'birthday_card') {
            if ($request->filled('staff_id')) {
                $staff = Staff::with('user')->find($request->staff_id);
                $subjectMode = 'staff';
            } else {
                $students = Student::onRoster()->orderBy('first_name')->get();
                $student = $request->filled('student_id')
                    ? $students->firstWhere('id', (int) $request->student_id)
                    : $students->first();
                $subjectMode = 'student';
            }
        }

        return view('school.engagement.designs.preview', [
            'design'      => $design,
            'students'    => $students,
            'student'     => $student,
            'staff'       => $staff,
            'subjectMode' => $subjectMode,
            'labels'      => self::CATEGORY_LABELS,
            'params'      => $request->query(),
        ]);
    }

    /**
     * Returns the substituted, image-inlined fabric doc as JSON so the browser
     * can render the card CLIENT-SIDE with fabric.js — no Browsershot, no Node,
     * no Chrome, no server round-trip beyond this fast JSON call. This is the
     * reliable path for interactive preview/download on any host.
     */
    public function renderData(Request $request, Certificate $design, EngagementRenderService $renderer): Response
    {
        $this->guardEngagement($design);

        $placeholders = $this->placeholdersFor($design, $request);

        try {
            $built = $renderer->buildRenderDoc($design, $placeholders);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'doc'      => $built['doc'],
            'cardW'    => $built['cardW'],
            'cardH'    => $built['cardH'],
            'filename' => $this->suggestFilename($design, $placeholders),
        ]);
    }

    /**
     * A meaningful download filename so a school downloading many cards can tell
     * them apart: "<student-name>-<class>" for birthdays, "<festival>-<year>"
     * for festivals, else the design name.
     */
    private function suggestFilename(Certificate $design, array $map): string
    {
        $parts = [];
        if ($design->category === 'birthday_card') {
            $parts = [$map['[student_name]'] ?? '', $map['[class_section]'] ?? ''];
        } elseif ($design->category === 'festival_banner') {
            $parts = [$map['[festival_name]'] ?? '', $map['[year]'] ?? ''];
        }

        $parts = array_filter(array_map('trim', $parts));
        $slug = Str::slug(implode(' ', $parts ?: [$design->name]));

        return $slug ?: 'card';
    }

    /**
     * Archive a downloaded card as a GeneratedDocument on the private disk.
     *
     * Preferred path: the client already rendered the card in-browser (fabric)
     * and posts the PNG here for archival — no Browsershot involved. If no image
     * is posted (e.g. a non-JS fallback), it renders server-side via Browsershot.
     */
    public function download(Request $request, Certificate $design, EngagementRenderService $renderer): Response
    {
        $this->guardEngagement($design);

        $png = $this->pngFromRequest($request);
        $fromClient = $png !== null;

        if ($png === null) {
            try {
                $png = $renderer->renderToImage($design, $this->placeholdersFor($design, $request));
            } catch (\Throwable $e) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
        }

        $schoolId = auth()->user()->school_id;
        // Private disk (storage/app), NOT public/ — served through the app.
        $path = 'engagement/generated/' . $schoolId . '/' . $design->category . '/' . uniqid('eng_', true) . '.png';
        Storage::disk('local')->put($path, $png);

        GeneratedDocument::create([
            'school_id'      => $schoolId,
            'student_id'     => ($design->category === 'birthday_card' && $request->filled('student_id'))
                ? (int) $request->student_id
                : null,
            'certificate_id' => $design->id,
            'document_type'  => $design->category,
            'html_content'   => null,
            'file_path'      => $path,
            'file_disk'      => 'local',
            'generated_by'   => auth()->id(),
            'status'         => 'active',
        ]);

        // The client already triggered its own download; just confirm archival.
        if ($fromClient) {
            return response()->json(['ok' => true]);
        }

        $filename = Str::slug($design->name ?: $design->category) . '.png';

        return response($png, 200)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * The client-rendered PNG bytes from the request — either an uploaded Blob
     * (preferred, reliable for large files) or a base64 data-URI fallback.
     */
    private function pngFromRequest(Request $request): ?string
    {
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if ($file->isValid() && str_starts_with((string) $file->getMimeType(), 'image/')) {
                $bytes = @file_get_contents($file->getRealPath());
                return $bytes !== false && $bytes !== '' ? $bytes : null;
            }
            return null;
        }

        return $this->decodePostedPng($request->input('image'));
    }

    /** Decode a `data:image/png;base64,...` URI to raw bytes, or null if invalid. */
    private function decodePostedPng(?string $dataUri): ?string
    {
        if (!is_string($dataUri) || !str_starts_with($dataUri, 'data:image/png;base64,')) {
            return null;
        }

        $binary = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);

        return ($binary === false || $binary === '') ? null : $binary;
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    /**
     * Build the '[tag]' => value substitution map for a design + request.
     * Birthday cards resolve a student (photo embedded as base64); festival
     * banners and pop-ups use school + festival details.
     *
     * @return array<string,string>
     */
    private function placeholdersFor(Certificate $design, Request $request): array
    {
        if ($design->category === 'birthday_card') {
            // Staff birthday card (Birthday Manager → staff row).
            if ($request->filled('staff_id')) {
                $staff = Staff::with('user')->find($request->staff_id); // SchoolScope keeps this tenant-safe
                if ($staff) {
                    return app(EngagementGreetingService::class)
                        ->staffBirthdayPlaceholders($staff, auth()->user()->school);
                }
            }

            $student = $request->filled('student_id')
                ? Student::find($request->student_id)          // SchoolScope keeps this tenant-safe
                : Student::onRoster()->inRandomOrder()->first();

            if ($student) {
                // studentPlaceholders() already includes school_name/logo/current_date
                // and embeds the photo as a data URI.
                $map = $this->studentPlaceholders($student);
                $map['[age]'] = (string) ($student->date_of_birth
                    ? \Carbon\Carbon::parse($student->date_of_birth)->age
                    : '');

                return $map;
            }
        }

        $base = $this->schoolPlaceholders();

        if ($design->category === 'festival_banner') {
            return array_merge($base, [
                '[festival_name]' => (string) $request->get('festival_name', 'Festival'),
                '[year]'          => (string) $request->get('year', now()->year),
                '[greeting_line]' => (string) $request->get('greeting_line', ''),
            ]);
        }

        return $base;
    }

    /** School half of the placeholder map (for subject-less designs). */
    private function schoolPlaceholders(): array
    {
        $school = auth()->user()->school;

        return [
            '[school_name]'     => (string) ($school->name ?? ''),
            '[school_logo_url]' => (string) ($school?->logo_url ?? ''),
            '[current_date]'    => now()->format('d M Y'),
        ];
    }

    /** A Certificate is only an engagement design if its category says so. */
    private function guardEngagement(Certificate $design): void
    {
        if (!in_array($design->category, Certificate::ENGAGEMENT_CATEGORIES, true)) {
            abort(404);
        }
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'name'              => 'required|string|max:255',
            'content'           => 'required|string',
            'category'          => 'required|in:' . implode(',', Certificate::ENGAGEMENT_CATEGORIES),
            'content_json'      => 'required|string',
            'back_content'      => 'nullable|string',
            'back_content_json' => 'nullable|string',
            'card_width_mm'     => 'nullable|numeric|min:20|max:500|required_with:card_height_mm',
            'card_height_mm'    => 'nullable|numeric|min:20|max:500|required_with:card_width_mm',
            'thumbnail_data'    => 'nullable|string|max:2000000',
            'ready_template_id' => 'nullable|integer|exists:ready_templates,id',
        ]);
    }

    private function payloadToRow(array $v): array
    {
        return [
            'name'              => $v['name'],
            'content'           => $v['content'],
            'content_json'      => $v['content_json'],
            'back_content'      => $v['back_content'] ?? null,
            'back_content_json' => $v['back_content_json'] ?? null,
            'type'              => 'engagement',
            'category'          => $v['category'],
            'editor_type'       => 'fabric',
            'card_width_mm'     => $v['card_width_mm'] ?? null,
            'card_height_mm'    => $v['card_height_mm'] ?? null,
            'ready_template_id' => $v['ready_template_id'] ?? null,
        ];
    }

    /**
     * Build the variable bag for the shared designer blade, pointing its form at
     * the engagement routes and swapping in category-appropriate merge fields.
     */
    private function designerArgs(?Certificate $certificateTemplate, string $category, ?ReadyTemplate $readyTemplate = null): array
    {
        $isEdit = (bool) $certificateTemplate;
        [$w, $h] = self::CATEGORY_SIZES[$category] ?? [105, 148];

        $args = [
            'certificateTemplate' => $certificateTemplate,
            'designerFormAction'  => $isEdit
                ? route('school.engagement.designs.update', $certificateTemplate->id)
                : route('school.engagement.designs.store'),
            'designerIndexRoute'  => route('school.engagement.designs.index', ['category' => $category]),
            'designerIndexLabel'  => 'Creatives',
            'typeSelectable'      => false,          // engagement designs are always type='engagement'
            'hiddenType'          => 'engagement',
            'hiddenCategory'      => $category,
            'mergeGroups'         => $this->mergeGroupsFor($category),
            // Category-appropriate blank canvas size (blade reads $defaultW/$defaultH).
            'defaultW'            => $w,
            'defaultH'            => $h,
        ];

        if ($readyTemplate) {
            $args['readyTemplate'] = $readyTemplate;
        }

        return $args;
    }

    /**
     * Merge-field groups shown in the designer per category. Tag names match the
     * engagement render resolver (Phase 2). Birthday cards carry the student;
     * festival banners and pop-ups are school/subject-only.
     */
    private function mergeGroupsFor(string $category): array
    {
        $images = fn (array $extra = []) => array_merge([
            ['tag' => 'school_logo_url', 'label' => 'School Logo', 'kind' => 'image', 'standin' => 'logo', 'w' => 16],
        ], $extra);

        $school = [
            ['tag' => 'school_name', 'label' => 'School Name'],
            ['tag' => 'current_date', 'label' => 'Current Date'],
        ];

        return match ($category) {
            'birthday_card' => [
                ['group' => 'Images', 'items' => $images([
                    ['tag' => 'student_photo_url', 'label' => 'Student Photo', 'kind' => 'image', 'standin' => 'avatar', 'w' => 22],
                ])],
                ['group' => 'Student', 'items' => [
                    ['tag' => 'student_name', 'label' => 'Student Name'],
                    ['tag' => 'first_name', 'label' => 'First Name'],
                    ['tag' => 'class_section', 'label' => term('class') . ' & ' . term('section')],
                    ['tag' => 'age', 'label' => 'Age (turning)'],
                    ['tag' => 'dob', 'label' => 'Date of Birth'],
                ]],
                ['group' => 'School', 'items' => $school],
            ],
            'festival_banner' => [
                ['group' => 'Images', 'items' => $images()],
                ['group' => 'Festival', 'items' => [
                    ['tag' => 'festival_name', 'label' => 'Festival Name'],
                    ['tag' => 'year', 'label' => 'Year'],
                    ['tag' => 'greeting_line', 'label' => 'Greeting Line'],
                ]],
                ['group' => 'School', 'items' => $school],
            ],
            default => [ // popup_card, story_card
                ['group' => 'Images', 'items' => $images()],
                ['group' => 'School', 'items' => $school],
            ],
        };
    }

    /**
     * Persist the designer's auto-generated thumbnail (base64 PNG data URI).
     * Same shape as CertificateTemplateController::storeThumbnailData.
     */
    private function storeThumbnailData(?string $dataUri): ?string
    {
        if (!$dataUri || !str_starts_with($dataUri, 'data:image/png;base64,')) {
            return null;
        }

        $binary = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $path = 'engagement-thumbnails/' . auth()->user()->school_id . '/' . uniqid('eng_', true) . '.png';

        return Storage::disk('public')->put($path, $binary) ? $path : null;
    }
}
