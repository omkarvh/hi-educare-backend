<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\IdCard;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\GeneratedDocument;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\FabricCardData;
use App\Traits\BuildsStudentCardPlaceholders;
use App\Traits\GeneratesCardDocuments;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Student ID Cards — the printing front door of the ID Cards module.
 *
 * The engine is the shared one (GeneratesCardDocuments: mm-accurate N-up
 * imposition, duplex backs, Canvas Designer per-student rendering, Browsershot
 * with DomPDF fallback). What is new here is the picking experience: a real
 * roster with photos and per-student checkboxes instead of a single
 * "all students in section" dropdown, and only ID-card designs on offer.
 */
class StudentIdCardController extends Controller
{
    use GeneratesCardDocuments;
    use BuildsStudentCardPlaceholders;

    public function index(Request $request): View
    {
        // Academic order (Nursery → KG → I → XII), not alphabetical — the same
        // ranking the rest of the panel uses.
        $classes = SchoolClass::with('sections')->orderedByLevel()->get();
        $templates = Certificate::studentCards()->orderBy('name')->get();

        $sections = $request->filled('class_id')
            ? Section::where('school_class_id', $request->class_id)->orderBy('name')->get()
            : collect();

        // Students load only once a class is chosen — the whole school at once is
        // never what someone printing cards wants, and it is a heavy query.
        $students = collect();
        if ($request->filled('class_id')) {
            $enr = Student::ENROLLMENT_ALIAS;
            $query = Student::onRoster()->where("{$enr}.school_class_id", $request->class_id);

            if ($request->filled('section_id')) {
                $query->where("{$enr}.section_id", $request->section_id);
            }

            $students = $query
                ->orderBy('students.roll_no')
                ->orderBy('students.first_name')
                ->get();
        }

        $missingPhotos = $students->filter(fn (Student $s) => !$this->hasPhoto($s))->count();

        return view('school.id-cards.students', compact(
            'classes',
            'sections',
            'students',
            'templates',
            'missingPhotos'
        ));
    }

    /**
     * Print the selected students' cards (preview page or PDF download).
     */
    public function generate(Request $request): Response
    {
        $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer',
            'template_id' => 'required|exists:certificates,id',
            'generation_mode' => 'required|in:id_card_grid,certificate_page',
            'output_type' => 'required|in:preview,pdf,images_zip',
        ] + $this->layoutValidationRules());

        // Per-card image export needs the imposed (grid) preview so each card
        // renders as its own canvas/cell — force grid mode for both the direct
        // server export (images_zip) and the client-side export (auto_images).
        if ($request->output_type === 'images_zip' || $request->boolean('auto_images')) {
            $request->merge(['generation_mode' => 'id_card_grid']);
        }

        $template = Certificate::findOrFail($request->template_id);
        $students = Student::whereIn('id', $request->student_ids)->get();

        if ($students->isEmpty()) {
            return redirect()->back()->with('error', 'No students found for the selected criteria.');
        }

        $templateContent = html_entity_decode($template->content, ENT_QUOTES, 'UTF-8');

        $useFabric = $this->wantsFabricRender($request, $template);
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
        $labels = [];

        foreach ($students as $student) {
            $placeholders = $this->studentPlaceholders($student);
            $finalHtml = str_replace(array_keys($placeholders), array_values($placeholders), $templateContent);
            $generatedDocs[] = $finalHtml;
            $labels[] = ($student->full_name ?: 'Student') . '_' . ($student->admission_no ?: $student->id);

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

            if ($request->boolean('archive_document')) {
                GeneratedDocument::create([
                    'school_id' => auth()->user()->school_id,
                    'student_id' => $student->id,
                    'certificate_id' => $template->id,
                    'document_type' => 'student_id_card',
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
            'pdfAction' => route('school.id-cards.students.generate'),
            'labels' => $labels,
            'allowImagesZip' => true,
        ]);
    }

    private function hasPhoto(Student $student): bool
    {
        return (bool) $student->photo;
    }
}
