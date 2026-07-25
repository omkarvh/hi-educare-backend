<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\CbcAssessment;
use App\Models\CbcAssessmentRecord;
use App\Models\CbcCompetency;
use App\Models\CbcPathway;
use App\Models\CbcStrand;
use App\Models\CbcSubStrand;
use App\Models\CbcTrack;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentCompetencyScore;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * CBC Demo Data Seeder
 *
 * Seeds comprehensive demo data for the Competency-Based Curriculum module:
 * - 7 Core Competencies (Generic framework)
 * - Strands & Sub-strands for Mathematics, English, Science
 * - Assessments with student grading records
 * - Competency scores for students
 * - Pathways & Tracks (Senior School)
 *
 * Usage:
 *   php artisan db:seed --class=CbcDemoDataSeeder
 *
 * Requirements:
 *   - A school must exist with at least one class, section, subjects, and students
 *   - The authenticated user (or school_id=1) is used for school scoping
 */
class CbcDemoDataSeeder extends Seeder
{
    private int $schoolId;

    public function run(): void
    {
        // Determine school_id: from authenticated user or fallback to first school
        $this->schoolId = Auth::check()
            ? (int) Auth::user()->school_id
            : (int) (DB::table('schools')->value('id') ?? 1);

        $this->command->info("🏫 Seeding CBC demo data for school_id: {$this->schoolId}");

        DB::transaction(function (): void {
            $this->seedCompetencies();
            $this->seedStrandsAndSubStrands();
            $this->seedAssessmentsWithRecords();
            $this->seedCompetencyScores();
            $this->seedPathwaysAndTracks();
        });

        $this->command->info('✅ CBC demo data seeding complete!');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. COMPETENCIES
    // ─────────────────────────────────────────────────────────────────────────
    private function seedCompetencies(): void
    {
        $this->command->info('  → Seeding Core Competencies...');

        $competencies = [
            ['name' => 'Communication & Collaboration', 'description' => 'Effective verbal, written, and non-verbal communication. Working cooperatively in diverse teams to achieve shared goals.'],
            ['name' => 'Critical Thinking & Problem Solving', 'description' => 'Analytical reasoning, logical thinking, evidence-based decision making, and innovative solutions to real-world problems.'],
            ['name' => 'Creativity & Imagination', 'description' => 'Generating original ideas, artistic expression, design thinking, and innovative approaches to challenges.'],
            ['name' => 'Citizenship & Social Responsibility', 'description' => 'Understanding rights and responsibilities, civic participation, empathy, environmental stewardship, and ethical behavior.'],
            ['name' => 'Digital Literacy & ICT', 'description' => 'Responsible use of digital tools, information literacy, online safety, coding fundamentals, and technology-enhanced learning.'],
            ['name' => 'Learning to Learn', 'description' => 'Self-directed learning skills, growth mindset, study strategies, metacognition, and lifelong learning habits.'],
            ['name' => 'Self-Efficacy & Personal Management', 'description' => 'Confidence, resilience, time management, goal-setting, emotional intelligence, and personal responsibility.'],
        ];

        $created = 0;
        foreach ($competencies as $comp) {
            $exists = CbcCompetency::withoutGlobalScopes()
                ->where('school_id', $this->schoolId)
                ->where('name', $comp['name'])
                ->exists();

            if (!$exists) {
                DB::table('cbc_competencies')->insert([
                    'school_id'   => $this->schoolId,
                    'name'        => $comp['name'],
                    'description' => $comp['description'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
                $created++;
            }
        }

        $this->command->info("    ✅ {$created} competencies created (skipped existing).");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. STRANDS & SUB-STRANDS
    // ─────────────────────────────────────────────────────────────────────────
    private function seedStrandsAndSubStrands(): void
    {
        $this->command->info('  → Seeding Strands & Sub-Strands...');

        // Get first 3 subjects from this school
        $subjects = Subject::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->limit(6)
            ->get();

        if ($subjects->isEmpty()) {
            $this->command->warn('    ⚠ No subjects found, skipping strands.');
            return;
        }

        // Curriculum data mapped by common subject names
        $curriculumMap = [
            'Mathematics' => [
                'Numbers & Operations' => [
                    ['name' => 'Place Value & Counting', 'learning_outcome' => 'Learner can identify and represent place values up to thousands',
                     'rubric_1' => 'Cannot identify place values', 'rubric_2' => 'Identifies ones and tens only',
                     'rubric_3' => 'Identifies place values up to hundreds', 'rubric_4' => 'Identifies and applies place values up to thousands'],
                    ['name' => 'Addition & Subtraction', 'learning_outcome' => 'Learner can add and subtract numbers up to 4 digits with regrouping',
                     'rubric_1' => 'Cannot add single digits', 'rubric_2' => 'Adds without regrouping',
                     'rubric_3' => 'Adds and subtracts with regrouping', 'rubric_4' => 'Solves complex multi-step word problems'],
                    ['name' => 'Multiplication & Division', 'learning_outcome' => 'Learner can multiply and divide 2-digit numbers',
                     'rubric_1' => 'Cannot recall basic facts', 'rubric_2' => 'Multiplies single digits',
                     'rubric_3' => 'Multiplies and divides 2-digit numbers', 'rubric_4' => 'Applies to real-world contexts fluently'],
                ],
                'Geometry & Measurement' => [
                    ['name' => 'Shapes & Properties', 'learning_outcome' => 'Learner can identify 2D and 3D shapes and describe their properties',
                     'rubric_1' => 'Cannot name basic shapes', 'rubric_2' => 'Names shapes but not properties',
                     'rubric_3' => 'Identifies shapes and describes key properties', 'rubric_4' => 'Classifies shapes by multiple properties and draws accurately'],
                    ['name' => 'Length, Mass & Capacity', 'learning_outcome' => 'Learner can measure and compare using standard units',
                     'rubric_1' => 'Cannot use measuring tools', 'rubric_2' => 'Measures with guidance',
                     'rubric_3' => 'Measures independently using correct units', 'rubric_4' => 'Converts between units and estimates accurately'],
                ],
                'Data Handling & Probability' => [
                    ['name' => 'Collecting & Representing Data', 'learning_outcome' => 'Learner can collect data and represent it using bar graphs and pictographs',
                     'rubric_1' => 'Cannot organize data', 'rubric_2' => 'Collects data but representation is inaccurate',
                     'rubric_3' => 'Creates accurate graphs with labels', 'rubric_4' => 'Interprets data, draws conclusions, and predicts trends'],
                ],
            ],
            'English' => [
                'Reading & Comprehension' => [
                    ['name' => 'Fluency & Expression', 'learning_outcome' => 'Learner reads grade-level texts fluently with expression',
                     'rubric_1' => 'Reads word-by-word, no expression', 'rubric_2' => 'Reads slowly with some expression',
                     'rubric_3' => 'Reads fluently with appropriate expression', 'rubric_4' => 'Reads with excellent expression and adjusts pace for meaning'],
                    ['name' => 'Comprehension Strategies', 'learning_outcome' => 'Learner can infer meaning, identify main ideas, and summarize texts',
                     'rubric_1' => 'Cannot recall basic details', 'rubric_2' => 'Identifies explicit information only',
                     'rubric_3' => 'Makes inferences and identifies main ideas', 'rubric_4' => 'Evaluates texts critically and synthesizes information'],
                ],
                'Writing & Composition' => [
                    ['name' => 'Narrative Writing', 'learning_outcome' => 'Learner can write structured narratives with beginning, middle, and end',
                     'rubric_1' => 'Cannot form coherent sentences', 'rubric_2' => 'Writes simple sentences on a topic',
                     'rubric_3' => 'Writes organized narratives with clear structure', 'rubric_4' => 'Writes engaging narratives with vivid description and dialogue'],
                    ['name' => 'Grammar & Punctuation', 'learning_outcome' => 'Learner uses correct grammar, spelling, and punctuation in writing',
                     'rubric_1' => 'Frequent errors impede meaning', 'rubric_2' => 'Some errors but meaning is clear',
                     'rubric_3' => 'Generally correct with minor errors', 'rubric_4' => 'Consistently accurate grammar and punctuation'],
                ],
                'Listening & Speaking' => [
                    ['name' => 'Oral Presentation', 'learning_outcome' => 'Learner presents ideas clearly to an audience using appropriate language',
                     'rubric_1' => 'Cannot present audibly', 'rubric_2' => 'Presents with prompts and limited clarity',
                     'rubric_3' => 'Presents clearly with good structure', 'rubric_4' => 'Engages audience confidently with persuasive language'],
                ],
            ],
            'Science' => [
                'Living Things & Environment' => [
                    ['name' => 'Plant & Animal Classification', 'learning_outcome' => 'Learner classifies living things based on observable characteristics',
                     'rubric_1' => 'Cannot distinguish living from non-living', 'rubric_2' => 'Groups by one characteristic',
                     'rubric_3' => 'Classifies using multiple characteristics', 'rubric_4' => 'Uses classification keys and explains reasoning'],
                    ['name' => 'Ecosystems & Food Chains', 'learning_outcome' => 'Learner explains energy flow in ecosystems using food chains and webs',
                     'rubric_1' => 'Cannot identify producers/consumers', 'rubric_2' => 'Identifies basic food chain',
                     'rubric_3' => 'Constructs food chains and explains energy flow', 'rubric_4' => 'Analyzes food webs and predicts ecosystem impact'],
                ],
                'Matter & Energy' => [
                    ['name' => 'States of Matter', 'learning_outcome' => 'Learner describes properties of solids, liquids, and gases',
                     'rubric_1' => 'Cannot name states of matter', 'rubric_2' => 'Names states but not properties',
                     'rubric_3' => 'Describes properties and gives examples', 'rubric_4' => 'Explains changes of state with particle theory'],
                    ['name' => 'Forces & Motion', 'learning_outcome' => 'Learner investigates the effects of forces on objects',
                     'rubric_1' => 'Cannot identify a force', 'rubric_2' => 'Identifies push and pull',
                     'rubric_3' => 'Describes force effects and measures them', 'rubric_4' => 'Designs experiments to investigate forces'],
                ],
                'Earth & Space' => [
                    ['name' => 'Weather & Climate', 'learning_outcome' => 'Learner records and interprets weather data',
                     'rubric_1' => 'Cannot describe weather elements', 'rubric_2' => 'Names weather elements',
                     'rubric_3' => 'Records and interprets weather data accurately', 'rubric_4' => 'Predicts weather patterns and explains climate factors'],
                ],
            ],
        ];

        $strandCount = 0;
        $subStrandCount = 0;

        foreach ($subjects as $subject) {
            // Try to match subject name to our curriculum map
            $subjectName = $subject->name;
            $matchedKey = null;

            foreach (array_keys($curriculumMap) as $key) {
                if (stripos($subjectName, $key) !== false || stripos($key, $subjectName) !== false) {
                    $matchedKey = $key;
                    break;
                }
            }

            if (!$matchedKey) {
                continue;
            }

            $strandsData = $curriculumMap[$matchedKey];

            foreach ($strandsData as $strandName => $subStrands) {
                // Check if strand already exists
                $strand = CbcStrand::withoutGlobalScopes()
                    ->where('school_id', $this->schoolId)
                    ->where('subject_id', $subject->id)
                    ->where('name', $strandName)
                    ->first();

                if (!$strand) {
                    $strand = DB::table('cbc_strands')->insertGetId([
                        'school_id'  => $this->schoolId,
                        'subject_id' => $subject->id,
                        'name'       => $strandName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $strandCount++;
                } else {
                    $strand = $strand->id;
                }

                foreach ($subStrands as $ss) {
                    $exists = CbcSubStrand::withoutGlobalScopes()
                        ->where('school_id', $this->schoolId)
                        ->where('cbc_strand_id', $strand)
                        ->where('name', $ss['name'])
                        ->exists();

                    if (!$exists) {
                        DB::table('cbc_sub_strands')->insert([
                            'school_id'        => $this->schoolId,
                            'cbc_strand_id'    => $strand,
                            'name'             => $ss['name'],
                            'learning_outcome' => $ss['learning_outcome'],
                            'rubric_1'         => $ss['rubric_1'],
                            'rubric_2'         => $ss['rubric_2'],
                            'rubric_3'         => $ss['rubric_3'],
                            'rubric_4'         => $ss['rubric_4'],
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);
                        $subStrandCount++;
                    }
                }
            }

            // Remove from map so we don't seed duplicates if multiple subjects match
            unset($curriculumMap[$matchedKey]);
        }

        $this->command->info("    ✅ {$strandCount} strands, {$subStrandCount} sub-strands created.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. ASSESSMENTS + STUDENT GRADING RECORDS
    // ─────────────────────────────────────────────────────────────────────────
    private function seedAssessmentsWithRecords(): void
    {
        $this->command->info('  → Seeding Assessments & Student Records...');

        $currentSession = AcademicSession::withoutGlobalScopes()
            ->where('is_current', true)
            ->first();

        if (!$currentSession) {
            $this->command->warn('    ⚠ No active academic session, skipping assessments.');
            return;
        }

        // Get first class and section with students
        $section = Section::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->first();

        if (!$section) {
            $this->command->warn('    ⚠ No sections found, skipping assessments.');
            return;
        }

        $students = Student::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereHas('sessions', function ($q) use ($section, $currentSession): void {
                $q->where('section_id', $section->id)
                    ->where('academic_session_id', $currentSession->id);
            })
            ->limit(15)
            ->get();

        if ($students->isEmpty()) {
            $this->command->warn('    ⚠ No students in the section, skipping assessments.');
            return;
        }

        // Get subjects that have strands
        $strandSubjects = CbcStrand::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->pluck('subject_id')
            ->unique();

        if ($strandSubjects->isEmpty()) {
            $this->command->warn('    ⚠ No strands found, skipping assessments.');
            return;
        }

        $staff = Staff::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->first();

        $taskTypes = ['classwork', 'project', 'practical', 'observation', 'group_work'];
        $assessmentCount = 0;
        $recordCount = 0;

        foreach ($strandSubjects as $subjectId) {
            $subject = Subject::withoutGlobalScopes()->find($subjectId);
            if (!$subject) {
                continue;
            }

            // Create 2 assessments per subject
            $assessmentNames = [
                "Term 1 Formative - {$subject->name}",
                "Term 1 Summative - {$subject->name}",
            ];

            foreach ($assessmentNames as $index => $assessmentName) {
                $exists = CbcAssessment::withoutGlobalScopes()
                    ->where('school_id', $this->schoolId)
                    ->where('assessment_name', $assessmentName)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $assessmentId = DB::table('cbc_assessments')->insertGetId([
                    'school_id'       => $this->schoolId,
                    'school_class_id' => $section->school_class_id,
                    'section_id'      => $section->id,
                    'subject_id'      => $subjectId,
                    'staff_id'        => $staff?->id,
                    'assessment_name' => $assessmentName,
                    'assessment_date' => Carbon::now()->subDays(30 - ($index * 15))->toDateString(),
                    'task_type'       => $taskTypes[array_rand($taskTypes)],
                    'max_rating'      => 4,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $assessmentCount++;

                // Get sub-strands for this subject's strands
                $subStrandIds = CbcSubStrand::withoutGlobalScopes()
                    ->where('school_id', $this->schoolId)
                    ->whereHas('strand', fn($q) => $q->where('subject_id', $subjectId))
                    ->pluck('id');

                // Grade each student on each sub-strand
                $records = [];
                $teacherComments = [
                    1 => ['Needs significant support.', 'Struggling with fundamentals.', 'Requires remedial attention.'],
                    2 => ['Making progress but needs practice.', 'Shows basic understanding.', 'Approaching grade level.'],
                    3 => ['Good work! Meets expectations.', 'Solid understanding demonstrated.', 'Consistent performance.'],
                    4 => ['Excellent! Exceeds expectations.', 'Outstanding mastery shown.', 'Exemplary work, keep it up!'],
                ];

                foreach ($students as $student) {
                    foreach ($subStrandIds as $subStrandId) {
                        // Weighted random: most students at 2-3, few at 1 or 4
                        $rand = mt_rand(1, 100);
                        if ($rand <= 10) {
                            $rating = 1;
                        } elseif ($rand <= 35) {
                            $rating = 2;
                        } elseif ($rand <= 75) {
                            $rating = 3;
                        } else {
                            $rating = 4;
                        }

                        $comments = $teacherComments[$rating];

                        $records[] = [
                            'school_id'          => $this->schoolId,
                            'cbc_assessment_id'  => $assessmentId,
                            'cbc_sub_strand_id'  => $subStrandId,
                            'student_id'         => $student->id,
                            'rating'             => $rating,
                            'teacher_comment'    => $comments[array_rand($comments)],
                            'created_at'         => now(),
                            'updated_at'         => now(),
                        ];
                    }
                }

                // Bulk insert in chunks
                foreach (array_chunk($records, 100) as $chunk) {
                    DB::table('cbc_assessment_records')->insert($chunk);
                    $recordCount += count($chunk);
                }
            }
        }

        $this->command->info("    ✅ {$assessmentCount} assessments, {$recordCount} student records created.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. COMPETENCY SCORES FOR STUDENTS
    // ─────────────────────────────────────────────────────────────────────────
    private function seedCompetencyScores(): void
    {
        $this->command->info('  → Seeding Student Competency Scores...');

        $currentSession = AcademicSession::withoutGlobalScopes()
            ->where('is_current', true)
            ->first();

        if (!$currentSession) {
            $this->command->warn('    ⚠ No active session, skipping competency scores.');
            return;
        }

        $competencies = CbcCompetency::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->get();

        if ($competencies->isEmpty()) {
            $this->command->warn('    ⚠ No competencies found, skipping scores.');
            return;
        }

        // Get students from first section
        $section = Section::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->first();

        if (!$section) {
            return;
        }

        $students = Student::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereHas('sessions', function ($q) use ($section, $currentSession): void {
                $q->where('section_id', $section->id)
                    ->where('academic_session_id', $currentSession->id);
            })
            ->limit(15)
            ->get();

        $remarks = [
            1 => ['Needs significant improvement in this area.', 'Below expected level — targeted support recommended.'],
            2 => ['Developing basic skills.', 'Shows emerging competency — encourage continued effort.'],
            3 => ['Demonstrates solid competency.', 'Meeting expectations consistently.', 'Good progress shown.'],
            4 => ['Outstanding demonstration of competency.', 'Exceeds expectations — a role model for peers.', 'Exceptional skill level.'],
            5 => ['Mastery level achieved.', 'Expert-level competency demonstrated.'],
        ];

        $scoreCount = 0;
        $records = [];

        foreach ($students as $student) {
            foreach ($competencies as $competency) {
                $exists = StudentCompetencyScore::withoutGlobalScopes()
                    ->where('school_id', $this->schoolId)
                    ->where('student_id', $student->id)
                    ->where('cbc_competency_id', $competency->id)
                    ->where('academic_session_id', $currentSession->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                // Weighted: mostly 3-4
                $rand = mt_rand(1, 100);
                if ($rand <= 5) {
                    $rating = 1;
                } elseif ($rand <= 20) {
                    $rating = 2;
                } elseif ($rand <= 55) {
                    $rating = 3;
                } elseif ($rand <= 85) {
                    $rating = 4;
                } else {
                    $rating = 5;
                }

                $ratingRemarks = $remarks[$rating];

                $records[] = [
                    'school_id'           => $this->schoolId,
                    'student_id'          => $student->id,
                    'cbc_competency_id'   => $competency->id,
                    'academic_session_id' => $currentSession->id,
                    'rating'              => $rating,
                    'remarks'             => $ratingRemarks[array_rand($ratingRemarks)],
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];
                $scoreCount++;
            }
        }

        foreach (array_chunk($records, 100) as $chunk) {
            DB::table('student_competency_scores')->insert($chunk);
        }

        $this->command->info("    ✅ {$scoreCount} competency scores created for {$students->count()} students.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. PATHWAYS & TRACKS (Senior School)
    // ─────────────────────────────────────────────────────────────────────────
    private function seedPathwaysAndTracks(): void
    {
        $this->command->info('  → Seeding Pathways & Tracks...');

        $pathwaysData = [
            [
                'name' => 'STEM Pathway',
                'description' => 'Science, Technology, Engineering, and Mathematics — preparing students for careers in engineering, medicine, IT, and research.',
                'tracks' => [
                    'Pure Sciences',
                    'Applied Sciences & Engineering',
                    'Computer Science & IT',
                ],
            ],
            [
                'name' => 'Arts & Sports Pathway',
                'description' => 'Creative arts, performing arts, and sports science — for students pursuing careers in design, media, athletics, and entertainment.',
                'tracks' => [
                    'Visual Arts & Design',
                    'Performing Arts & Music',
                    'Sports Science & Physical Education',
                ],
            ],
            [
                'name' => 'Social Sciences Pathway',
                'description' => 'Humanities, business, and social sciences — preparing students for careers in law, governance, economics, and social development.',
                'tracks' => [
                    'Business & Entrepreneurship',
                    'Languages & Humanities',
                    'Law & Governance',
                ],
            ],
        ];

        $pathwayCount = 0;
        $trackCount = 0;

        foreach ($pathwaysData as $pd) {
            $exists = CbcPathway::withoutGlobalScopes()
                ->where('school_id', $this->schoolId)
                ->where('name', $pd['name'])
                ->exists();

            if ($exists) {
                continue;
            }

            $pathwayId = DB::table('cbc_pathways')->insertGetId([
                'school_id'   => $this->schoolId,
                'name'        => $pd['name'],
                'description' => $pd['description'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            $pathwayCount++;

            foreach ($pd['tracks'] as $trackName) {
                DB::table('cbc_tracks')->insert([
                    'school_id'      => $this->schoolId,
                    'cbc_pathway_id' => $pathwayId,
                    'name'           => $trackName,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
                $trackCount++;
            }
        }

        $this->command->info("    ✅ {$pathwayCount} pathways, {$trackCount} tracks created.");
    }
}
