<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamAttemptSection;
use App\Models\OnlineExamPracticeProgress;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\OnlineExam\QuestionPayloadBuilder;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo online-exam data for end-to-end testing (panel + apps).
 *
 * Creates three published papers — one of each kind (exam / quiz / practice) —
 * for Nursery · Section A, each built from a bank of all nine question types
 * with real content and answer keys, so every renderer and grader can be
 * exercised without hand-building anything.
 *
 * Idempotent: every run first removes the prior demo papers (title `Demo:%`) and
 * demo questions (code `demo-%`) with their dependents, then rebuilds.
 *
 * Run: php artisan db:seed --class=OnlineExamSeeder
 */
class OnlineExamSeeder extends Seeder
{
    private School $school;
    private ?int $sessionId;
    private SchoolClass $class;
    private Section $section;
    private Subject $subject;

    /** @var array<string, QuestionBank> */
    private array $bank = [];

    public function run(): void
    {
        $this->school = School::first();
        if (!$this->school) {
            $this->command->error('No school found.');
            return;
        }

        $this->sessionId = AcademicSession::where('school_id', $this->school->id)
            ->where('is_current', true)->value('id');

        $this->class = SchoolClass::where('school_id', $this->school->id)
            ->where('name', 'Nursery')->first()
            ?? SchoolClass::where('school_id', $this->school->id)->first();

        $this->section = Section::where('school_class_id', $this->class->id)
            ->whereRaw('LOWER(name) = ?', ['a'])->first()
            ?? Section::where('school_class_id', $this->class->id)->first();

        $this->subject = Subject::where('school_id', $this->school->id)->first();

        if (!$this->class || !$this->section || !$this->subject) {
            $this->command->error('Could not resolve a class / section / subject to seed.');
            return;
        }

        $this->command->info("Target: {$this->class->name} · Section {$this->section->name} · {$this->subject->name}");

        DB::transaction(function () {
            $this->cleanup();
            $this->seedTopics();
            $this->seedQuestions();
            $this->seedExams();
        });

        $this->command->info("\n✅ Done. Three demo papers are live for {$this->class->name} · {$this->section->name}:");
        $this->command->info('   • Demo: All Question Types (Exam)  — every renderer');
        $this->command->info('   • Demo: Quick Quiz                 — short MCQ quiz');
        $this->command->info('   • Demo: Practice Set (Adaptive)    — instant feedback + mastery ladder');
        $this->command->info("Log in on the app as a student in {$this->class->name} · Section {$this->section->name} to see them.");
    }

    // ── cleanup ─────────────────────────────────────────────────────────────
    private function cleanup(): void
    {
        $exams = OnlineExam::where('school_id', $this->school->id)
            ->where('title', 'like', 'Demo:%')->get();

        foreach ($exams as $exam) {
            $attemptIds = $exam->attempts()->pluck('id');
            OnlineExamAnswer::whereIn('online_exam_attempt_id', $attemptIds)->delete();
            OnlineExamAttemptSection::whereIn('online_exam_attempt_id', $attemptIds)->delete();
            $exam->attempts()->delete();
            foreach ($exam->schedules as $schedule) {
                $schedule->targets()->delete();
            }
            $exam->schedules()->delete();
            $exam->examQuestions()->delete();
            $exam->sections()->delete();
            $exam->delete();
        }

        $questions = QuestionBank::withTrashed()
            ->where('school_id', $this->school->id)
            ->where('code', 'like', 'demo-%')->get();

        foreach ($questions as $q) {
            OnlineExamPracticeProgress::where('question_bank_id', $q->id)->delete();
            $q->forceDelete();
        }
    }

    // ── topics ──────────────────────────────────────────────────────────────
    private array $topics = [];

    private function seedTopics(): void
    {
        foreach (['Grammar', 'Vocabulary'] as $name) {
            $this->topics[$name] = QuestionTopic::firstOrCreate(
                ['school_id' => $this->school->id, 'subject_id' => $this->subject->id, 'name' => $name],
            );
        }
    }

    // ── question bank ─────────────────────────────────────────────────────────
    private function q(string $code, array $attrs): QuestionBank
    {
        $attributes = array_merge([
            'school_id'       => $this->school->id,
            'school_class_id' => $this->class->id,
            'subject_id'      => $this->subject->id,
            'code'            => $code,
            'answer_key'      => [],
            'content'         => [],
            'marks'           => 1,
            'difficulty'      => 'medium',
            'is_active'       => true,
            'meta'            => ['demo' => true],
        ], $attrs);

        // The legacy mirror is DERIVED, never hand-written — the seeder used to
        // set its own `options`/`correct_answer`, and for the types that have no
        // legacy form (mcq_multi, true_false) it wrote values the real writers
        // never would. `online-exam:verify-backfill` flagged exactly those rows.
        $attributes = array_merge($attributes, app(QuestionPayloadBuilder::class)->legacyColumns(
            (string) ($attributes['question_type'] ?? 'mcq_single'),
            is_array($attributes['content']) ? $attributes['content'] : [],
            is_array($attributes['answer_key']) ? $attributes['answer_key'] : [],
        ));

        $question = QuestionBank::create($attributes);

        $this->bank[$code] = $question;
        return $question;
    }

    private function seedQuestions(): void
    {
        $grammar = $this->topics['Grammar']->id;
        $vocab = $this->topics['Vocabulary']->id;

        // 1. mcq_single
        $this->q('demo-mcq1', [
            'question' => 'Which of these words is a noun?',
            'question_type' => 'mcq_single', 'difficulty' => 'easy', 'marks' => 1,
            'question_topic_id' => $grammar,
            'content' => ['choices' => [
                ['id' => 'A', 'html' => 'Run'], ['id' => 'B', 'html' => 'Happiness'], ['id' => 'C', 'html' => 'Quickly'],
            ]],
            'answer_key' => ['choice' => 'B'],
        ]);

        // 2. mcq_single (harder)
        $this->q('demo-mcq2', [
            'question' => 'What is the past tense of "go"?',
            'question_type' => 'mcq_single', 'difficulty' => 'medium', 'marks' => 1,
            'question_topic_id' => $grammar,
            'content' => ['choices' => [
                ['id' => 'A', 'html' => 'Goed'], ['id' => 'B', 'html' => 'Went'], ['id' => 'C', 'html' => 'Gone'],
            ]],
            'answer_key' => ['choice' => 'B'],
        ]);

        // 3. mcq_multi
        $this->q('demo-multi1', [
            'question' => 'Which of these letters are vowels? (Select two)',
            'question_type' => 'mcq_multi', 'difficulty' => 'medium', 'marks' => 2,
            'question_topic_id' => $vocab,
            'content' => ['choices' => [
                ['id' => 'A', 'html' => 'a'], ['id' => 'B', 'html' => 'b'], ['id' => 'C', 'html' => 'e'], ['id' => 'D', 'html' => 'd'],
            ]],
            'answer_key' => ['choices' => ['A', 'C']],
        ]);

        // 4. true_false
        $this->q('demo-tf1', [
            'question' => 'The word "quickly" is an adverb.',
            'question_type' => 'true_false', 'difficulty' => 'easy', 'marks' => 1,
            'question_topic_id' => $grammar,
            'content' => [],
            'answer_key' => ['value' => true],
            'correct_answer' => 'true',
        ]);

        // 5. match_following
        $this->q('demo-match1', [
            'question' => 'Match each animal to the sound it makes.',
            'question_type' => 'match_following', 'difficulty' => 'medium', 'marks' => 3,
            'content' => [
                'left' => [['id' => 'l1', 'html' => 'Dog'], ['id' => 'l2', 'html' => 'Cat'], ['id' => 'l3', 'html' => 'Cow']],
                'right' => [['id' => 'r1', 'html' => 'Bark'], ['id' => 'r2', 'html' => 'Meow'], ['id' => 'r3', 'html' => 'Moo']],
            ],
            'answer_key' => ['pairs' => ['l1' => 'r1', 'l2' => 'r2', 'l3' => 'r3']],
        ]);

        // 6. ordering
        $this->q('demo-order1', [
            'question' => 'Put these days of the week in the correct order.',
            'question_type' => 'ordering', 'difficulty' => 'hard', 'marks' => 2,
            'content' => ['items' => [
                ['id' => 'i1', 'html' => 'Monday'], ['id' => 'i2', 'html' => 'Tuesday'],
                ['id' => 'i3', 'html' => 'Wednesday'], ['id' => 'i4', 'html' => 'Thursday'],
            ]],
            'answer_key' => ['order' => ['i1', 'i2', 'i3', 'i4']],
        ]);

        // 7. fill_blanks
        $this->q('demo-blank1', [
            'question' => 'Fill in the animal sounds.',
            'question_type' => 'fill_blanks', 'difficulty' => 'medium', 'marks' => 2,
            'content' => ['template' => 'A cat says {{1}} and a dog says {{2}}.',
                'blanks' => [['n' => 1, 'width' => 10], ['n' => 2, 'width' => 10]]],
            'answer_key' => ['blanks' => ['1' => ['meow'], '2' => ['bark', 'woof']], 'ignore_case' => true, 'trim' => true],
        ]);

        // 8. short_answer
        $this->q('demo-short1', [
            'question' => 'What is the opposite of "hot"?',
            'question_type' => 'short_answer', 'difficulty' => 'easy', 'marks' => 1,
            'question_topic_id' => $vocab,
            'content' => ['max_length' => 50],
            'answer_key' => ['accepted' => ['cold'], 'ignore_case' => true],
        ]);

        // 9. paragraph (needs manual grading)
        $this->q('demo-para1', [
            'question' => 'Write two sentences about your favourite animal.',
            'question_type' => 'paragraph', 'difficulty' => 'hard', 'marks' => 4,
            'content' => ['min_words' => 5, 'max_words' => 100, 'rubric_html' => 'Award for two clear, correct sentences.'],
            'answer_key' => [],
            'solution_html' => 'Any two grammatical sentences about an animal.',
        ]);

        // 10. comprehension container + two children
        $container = $this->q('demo-comp1', [
            'question' => 'Read the passage and answer the questions.',
            'question_type' => 'comprehension', 'difficulty' => 'medium', 'marks' => 0,
            'content' => ['passage_html' => '<p>The sun rises in the east and sets in the west. It gives us light and warmth during the day.</p>'],
            'answer_key' => [],
        ]);

        $this->q('demo-comp1-c1', [
            'question' => 'Where does the sun rise?',
            'question_type' => 'mcq_single', 'difficulty' => 'easy', 'marks' => 1,
            'parent_question_id' => $container->id,
            'content' => ['choices' => [
                ['id' => 'A', 'html' => 'In the east'], ['id' => 'B', 'html' => 'In the west'], ['id' => 'C', 'html' => 'In the north'],
            ]],
            'answer_key' => ['choice' => 'A'],
        ]);

        $this->q('demo-comp1-c2', [
            'question' => 'The sun gives us light and warmth.',
            'question_type' => 'true_false', 'difficulty' => 'easy', 'marks' => 1,
            'parent_question_id' => $container->id,
            'content' => [],
            'answer_key' => ['value' => true], 'correct_answer' => 'true',
        ]);
    }

    // ── exams ──────────────────────────────────────────────────────────────
    private function seedExams(): void
    {
        $this->makeExam(
            'Demo: All Question Types (Exam)', 'exam', 45,
            ['demo-mcq1', 'demo-multi1', 'demo-tf1', 'demo-match1', 'demo-order1', 'demo-blank1', 'demo-short1', 'demo-para1', 'demo-comp1-c1', 'demo-comp1-c2'],
        );

        $this->makeExam(
            'Demo: Quick Quiz', 'quiz', 10,
            ['demo-mcq1', 'demo-mcq2', 'demo-tf1'],
        );

        $this->makeExam(
            'Demo: Practice Set (Adaptive)', 'practice', 20,
            ['demo-mcq1', 'demo-mcq2', 'demo-multi1', 'demo-tf1', 'demo-short1'],
            settings: [
                'practice_instant_feedback' => true,
                'practice_adaptive'         => true,
                'show_difficulty'           => true,
                'restrict_attempts'         => false,
                'allow_review'              => true,
            ],
        );
    }

    /**
     * @param array<int, string> $codes
     * @param array<string, mixed> $settings
     */
    private function makeExam(string $title, string $type, int $duration, array $codes, array $settings = []): void
    {
        $questions = collect($codes)->map(fn ($c) => $this->bank[$c])->filter();
        $totalMarks = (float) $questions->sum('marks');

        $exam = OnlineExam::create([
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->sessionId,
            'school_class_id'     => $this->class->id,
            'section_id'          => $this->section->id,
            'subject_id'          => $this->subject->id,
            'title'               => $title,
            'type'                => $type,
            'publish_state'       => 'published',
            'duration_minutes'    => $duration,
            'start_time'          => Carbon::now()->subHour(),
            'end_time'            => Carbon::now()->addDays(30),
            'total_marks'         => $totalMarks,
            'passing_marks'       => (int) ceil($totalMarks * 0.4),
            'settings'            => $settings ?: null,
        ]);

        $section = $exam->sections()->create([
            'school_id' => $this->school->id, 'name' => 'Section 1', 'position' => 1,
        ]);

        $position = 0;
        foreach ($questions as $q) {
            $exam->examQuestions()->create([
                'school_id'              => $this->school->id,
                'online_exam_section_id' => $section->id,
                'question_bank_id'       => $q->id,
                'position'               => ++$position,
            ]);
            QuestionBank::whereKey($q->id)->increment('usage_count');
        }

        $schedule = $exam->schedules()->create([
            'school_id'        => $this->school->id,
            'title'            => 'Main schedule',
            'starts_at'        => Carbon::now()->subHour(),
            'ends_at'          => Carbon::now()->addDays(30),
            'duration_minutes' => $duration,
            'is_active'        => true,
        ]);

        $schedule->targets()->create([
            'school_id'       => $this->school->id,
            'school_class_id' => $this->class->id,
            'section_id'      => $this->section->id,
        ]);

        $this->command->info("  ✓ {$title} — {$questions->count()} questions, {$totalMarks} marks");
    }
}
