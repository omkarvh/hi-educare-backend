<?php

namespace App\Http\Controllers\School\Certificate;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\GeneratedDocument;
use App\Services\FabricCardData;
use App\Traits\BuildsStudentCardPlaceholders;
use App\Traits\GeneratesCardDocuments;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GenerateDocumentController extends Controller
{
    use GeneratesCardDocuments;
    use BuildsStudentCardPlaceholders;

    /**
     * Display the document generation form.
     */
    public function index(): \Illuminate\View\View
    {
        $classes = SchoolClass::with('sections')->orderedByLevel()->get();

        // Certificates only: ID cards now have their own module (ID Cards →
        // Student ID Cards), so printing them from here would just be a second,
        // worse door to the same engine.
        $templates = Certificate::studentCertificates()
            ->where('name', 'not like', '%fee%')
            ->where('name', 'not like', '%marksheet%')
            ->where('name', 'not like', '%staff%')
            ->where('name', 'not like', '%receipt%')
            ->where('name', 'not like', '%invoice%')
            ->get();

        return view('school.certificates.generate.form', compact('classes', 'templates'));
    }

    /**
     * The single method to generate documents.
     */
    public function generate(Request $request): Response
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'student_id' => 'required|string',
            'template_id' => 'required|exists:certificates,id',
            'generation_mode' => 'required|in:id_card_grid,certificate_page',
            'output_type' => 'required|in:preview,pdf',
        ] + $this->layoutValidationRules());

        $template = Certificate::findOrFail($request->template_id);
        $templateContent = html_entity_decode($template->content, ENT_QUOTES, 'UTF-8');

        // --- INTERACTIVE SMART TEMPLATE LOGIC ---
        preg_match_all('/\[input:(.*?)\]/', $templateContent, $matches);
        $interactiveFields = array_unique($matches[1]);

        if (!empty($interactiveFields)) {
            if (!$request->student_id || $request->student_id === 'all') {
                return redirect()->back()->with('error', 'This template requires manual data entry (interactive fields) and can only be generated for a single student at a time.');
            }

            $student = Student::findOrFail($request->student_id);

            // Pre-fill standard DB placeholders for the live preview
            $placeholders = $this->studentPlaceholders($student);
            $preFilledHtml = str_replace(array_keys($placeholders), array_values($placeholders), $templateContent);

            return response()->view('school.certificates.generate.interactive_prompt', [
                'template' => $template,
                'student' => $student,
                'interactiveFields' => $interactiveFields,
                'originalRequest' => $request->all(),
                'preFilledHtml' => $preFilledHtml
            ]);
        }
        // --- END INTERACTIVE LOGIC ---

        $students = collect();

        if ($request->student_id && $request->student_id !== 'all') {
            $student = Student::find($request->student_id);
            if ($student) {
                $students = collect([$student]);
            }
        } else {
            // The register of the session being viewed — NOT only currently-active
            // students. A transfer certificate is wanted precisely by the student who
            // has left, and a bonafide by the one who has passed out; filtering them
            // out made those documents impossible to generate for the people who need
            // them most.
            $students = Student::onRegister()
                ->where(Student::ENROLLMENT_ALIAS . '.section_id', $request->section_id)
                ->get();
        }

        if ($students->isEmpty()) {
            return redirect()->back()->with('error', 'No students found for the selected criteria.');
        }

        // Canvas Designer templates re-render per student with fabric.js in the
        // browser / Browsershot page (Strategy B) so long names shrink-to-fit.
        // The str_replace'd SVG docs are still built for archive + DomPDF fallback.
        $useFabric = $this->wantsFabricRender($request, $template);

        // Optional back side (grid mode): substituted per student like the front
        $wantsBack = in_array($request->input('back_mode'), ['duplex', 'side_by_side'], true)
            && $request->generation_mode === 'id_card_grid';
        $backTemplateContent = ($wantsBack && $template->back_content)
            ? html_entity_decode($template->back_content, ENT_QUOTES, 'UTF-8')
            : null;
        $useFabricBack = $useFabric && $wantsBack && !empty($template->back_content_json);

        $generatedDocs = [];
        $fabricDocs = [];
        $backDocs = [];
        $fabricBackDocs = [];
        foreach ($students as $student) {
            $placeholders = $this->studentPlaceholders($student);
            $finalHtml = str_replace(array_keys($placeholders), array_values($placeholders), $templateContent);
            $generatedDocs[] = $finalHtml;

            if ($useFabric) {
                $doc = FabricCardData::substitute($template->content_json, $placeholders);
                if ($doc === null) {
                    $useFabric = false; // unusable JSON — fall back to the SVG pipeline entirely
                } else {
                    $fabricDocs[] = $doc;
                }
            }

            if ($backTemplateContent !== null) {
                $backDocs[] = str_replace(array_keys($placeholders), array_values($placeholders), $backTemplateContent);
            }
            if ($useFabricBack) {
                $backDoc = FabricCardData::substitute($template->back_content_json, $placeholders);
                if ($backDoc === null) {
                    $useFabricBack = false;
                } else {
                    $fabricBackDocs[] = $backDoc;
                }
            }

            // Archive the exact HTML if requested
            if ($request->has('archive_document') && $request->archive_document == '1') {
                GeneratedDocument::create([
                    'school_id' => auth()->user()->school_id,
                    'student_id' => $student->id,
                    'certificate_id' => $template->id,
                    'document_type' => $this->documentTypeFor($template),
                    'html_content' => $finalHtml,
                    'generated_by' => auth()->id(),
                    'status' => 'active',
                ]);
            }
        }

        return $this->respondWithDocuments($request, $template, $generatedDocs, [
            'fabricDocs' => $useFabric ? $fabricDocs : null,
            'backDocs' => $backTemplateContent !== null ? $backDocs : null,
            'fabricBackDocs' => $useFabricBack ? $fabricBackDocs : null,
        ]);
    }

    /**
     * Process the submitted interactive generation form.
     */
    public function processInteractiveGeneration(Request $request): Response
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'template_id' => 'required|exists:certificates,id',
            'generation_mode' => 'required|in:id_card_grid,certificate_page',
            'output_type' => 'required|in:preview,pdf',
            'interactive_inputs' => 'required|array',
        ] + $this->layoutValidationRules());

        $template = Certificate::findOrFail($request->template_id);
        $student = Student::findOrFail($request->student_id);

        $templateContent = html_entity_decode($template->content, ENT_QUOTES, 'UTF-8');
        $placeholders = $this->studentPlaceholders($student);

        // Replace DB placeholders
        $finalHtml = str_replace(array_keys($placeholders), array_values($placeholders), $templateContent);

        // Replace Interactive placeholders
        foreach ($request->interactive_inputs as $label => $value) {
            $tag = '[input:' . $label . ']';
            $finalHtml = str_replace($tag, e($value), $finalHtml); // Escape value to prevent XSS if they type HTML
        }

        $generatedDocs = [$finalHtml];

        // Full substitution map incl. interactive values (canvas text needs no HTML escaping)
        $fullMap = $placeholders;
        foreach ($request->interactive_inputs as $label => $value) {
            $fullMap['[input:' . $label . ']'] = (string) $value;
        }

        // Strategy-B fabric doc
        $fabricDocs = null;
        if ($this->wantsFabricRender($request, $template)) {
            $doc = FabricCardData::substitute($template->content_json, $fullMap);
            $fabricDocs = $doc === null ? null : [$doc];
        }

        // Optional back side (single student)
        $wantsBack = in_array($request->input('back_mode'), ['duplex', 'side_by_side'], true)
            && $request->generation_mode === 'id_card_grid';
        $backDocs = null;
        $fabricBackDocs = null;
        if ($wantsBack && $template->back_content) {
            $backHtml = html_entity_decode($template->back_content, ENT_QUOTES, 'UTF-8');
            $backHtml = str_replace(array_keys($placeholders), array_values($placeholders), $backHtml);
            foreach ($request->interactive_inputs as $label => $value) {
                $backHtml = str_replace('[input:' . $label . ']', e($value), $backHtml);
            }
            $backDocs = [$backHtml];

            if ($fabricDocs && $template->back_content_json) {
                $backDoc = FabricCardData::substitute($template->back_content_json, $fullMap);
                $fabricBackDocs = $backDoc === null ? null : [$backDoc];
            }
        }

        // Archive the exact HTML if requested
        if ($request->has('archive_document') && $request->archive_document == '1') {
            GeneratedDocument::create([
                'school_id' => auth()->user()->school_id,
                'student_id' => $student->id,
                'certificate_id' => $template->id,
                'document_type' => $this->documentTypeFor($template),
                'html_content' => $finalHtml,
                'generated_by' => auth()->id(),
                'status' => 'active',
            ]);
        }

        return $this->respondWithDocuments($request, $template, $generatedDocs, [
            'fabricDocs' => $fabricDocs,
            'backDocs' => $backDocs,
            'fabricBackDocs' => $fabricBackDocs,
        ]);
    }

    /**
     * What to record in the archive's `document_type` column.
     *
     * This used to store `$template->type`, which is `student`|`staff` — WHO the
     * template is for, not what it is. Every archived certificate therefore read
     * "student" in the ledger, and a TC was indistinguishable from a bonafide.
     *
     * Exit documents get a stable, machine-checkable label so the TC & Exit
     * module can recognise them without re-joining the template on every query;
     * everything else records the template's own name, which is what an office
     * looking down the ledger actually wants to read.
     */
    private function documentTypeFor(Certificate $template): string
    {
        if ($template->is_exit_document) {
            return GeneratedDocument::TYPE_TRANSFER_CERTIFICATE;
        }

        return $template->name ?: 'Certificate';
    }
}
