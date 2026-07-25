<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CbcCompetency;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCompetencyScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompetencyController extends Controller
{
    public function index()
    {
        $competencies = CbcCompetency::orderBy('name')->get();

        return view('school.cbc.competencies.index', compact('competencies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        CbcCompetency::create($validated);

        return redirect()->back()->with('success', 'Competency created successfully.');
    }

    public function destroy(CbcCompetency $competency)
    {
        $competency->delete();

        return redirect()->back()->with('success', 'Competency deleted successfully.');
    }

    /**
     * Show the class/section selector before competency assessment.
     */
    public function assessmentSelect()
    {
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.cbc.competencies.select', compact('classes'));
    }

    /**
     * Show the competency assessment grid for a section.
     */
    public function assess(Request $request)
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
        ]);

        $section = Section::with('schoolClass')->findOrFail($request->section_id);
        $competencies = CbcCompetency::orderBy('name')->get();
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();

        // Register when reading a closed year, roster when scoring the live one.
        // See Cbc\AssessmentController.
        $students = (\App\Support\AcademicContext::isHistorical()
                ? Student::onRegister($currentSession->id)
                : Student::onRoster($currentSession->id))
            ->where(Student::ENROLLMENT_ALIAS . '.section_id', $request->section_id)
            ->orderBy('students.first_name')
            ->get();

        $existingScores = StudentCompetencyScore::where('academic_session_id', $currentSession->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn($s) => $s->student_id . '_' . $s->cbc_competency_id);

        return view('school.cbc.competencies.assess', compact(
            'section', 'competencies', 'students', 'existingScores', 'currentSession'
        ));
    }

    /**
     * Store competency scores for students.
     */
    public function storeScores(Request $request)
    {
        $validated = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.competency_id' => 'required|exists:cbc_competencies,id',
            'scores.*.rating' => 'nullable|integer|min:1|max:5',
            'scores.*.remarks' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['scores'] as $score) {
                if ($score['rating'] === null) {
                    continue;
                }

                StudentCompetencyScore::updateOrCreate(
                    [
                        'student_id' => $score['student_id'],
                        'cbc_competency_id' => $score['competency_id'],
                        'academic_session_id' => $validated['academic_session_id'],
                    ],
                    [
                        'rating' => $score['rating'],
                        'remarks' => $score['remarks'] ?? null,
                    ]
                );
            }
        });

        return redirect()->back()->with('success', 'Competency scores saved successfully.');
    }

    /**
     * Seed default competencies based on country framework (optional, on-demand).
     */
    public function seedDefaults(Request $request)
    {
        $request->validate([
            'country' => 'required|in:kenya,nigeria,generic',
        ]);

        $defaults = $this->getDefaultCompetencies($request->country);
        $schoolId = Auth::user()->school_id;

        $created = 0;
        foreach ($defaults as $comp) {
            $exists = CbcCompetency::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('name', $comp['name'])
                ->exists();

            if (!$exists) {
                CbcCompetency::create([
                    'name' => $comp['name'],
                    'description' => $comp['description'],
                ]);
                $created++;
            }
        }

        return redirect()->back()->with('success', "{$created} default competencies seeded.");
    }

    /**
     * @return array<int, array{name: string, description: string}>
     */
    private function getDefaultCompetencies(string $country): array
    {
        return match ($country) {
            'kenya' => [
                ['name' => 'Communication & Collaboration', 'description' => 'Ability to communicate effectively and work with others.'],
                ['name' => 'Critical Thinking & Problem Solving', 'description' => 'Ability to analyze issues and find solutions.'],
                ['name' => 'Creativity & Imagination', 'description' => 'Ability to generate new ideas and approaches.'],
                ['name' => 'Citizenship', 'description' => 'Understanding of rights, responsibilities, and civic participation.'],
                ['name' => 'Digital Literacy', 'description' => 'Ability to use technology responsibly and effectively.'],
                ['name' => 'Learning to Learn', 'description' => 'Self-directed learning skills and growth mindset.'],
                ['name' => 'Self-Efficacy', 'description' => 'Confidence and personal effectiveness in achieving goals.'],
            ],
            'nigeria' => [
                ['name' => 'Critical Thinking & Problem Solving', 'description' => 'Analytical reasoning, logical thinking, and innovative solutions.'],
                ['name' => 'Communication', 'description' => 'Clear expression of ideas in written and spoken forms.'],
                ['name' => 'Collaboration & Leadership', 'description' => 'Teamwork, peer learning, and responsible leadership.'],
                ['name' => 'Digital Literacy & ICT', 'description' => 'Responsible use of digital tools and information technology.'],
                ['name' => 'Entrepreneurship & Financial Literacy', 'description' => 'Innovation, business thinking, and financial management.'],
                ['name' => 'Civic Values & National Consciousness', 'description' => 'Patriotism, cultural awareness, and community responsibility.'],
                ['name' => 'Creativity & Innovation', 'description' => 'Imagination, artistic expression, and innovative problem-solving.'],
            ],
            'generic' => [
                ['name' => 'Communication', 'description' => 'Effective verbal, written, and non-verbal communication skills.'],
                ['name' => 'Critical Thinking', 'description' => 'Analytical reasoning and evidence-based decision making.'],
                ['name' => 'Collaboration', 'description' => 'Working effectively with diverse teams and groups.'],
                ['name' => 'Creativity', 'description' => 'Generating innovative ideas and creative solutions.'],
                ['name' => 'Digital Literacy', 'description' => 'Competent and responsible use of technology.'],
                ['name' => 'Self-Management', 'description' => 'Personal responsibility, time management, and resilience.'],
                ['name' => 'Social Responsibility', 'description' => 'Ethical behavior, empathy, and community engagement.'],
            ],
        };
    }
}
