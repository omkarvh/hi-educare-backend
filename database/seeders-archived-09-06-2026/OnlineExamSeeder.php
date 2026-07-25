<?php

namespace Database\Seeders;

use App\Models\OnlineExam;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OnlineExamSeeder extends Seeder
{
    public function run(): void
    {
        // Get the first school (Yug International)
        $school = School::first();
        if (!$school) {
            $this->command->error('No school found!');
            return;
        }

        $this->command->info("Seeding for school: {$school->name} (ID: {$school->id})");

        // Get classes with sections and subjects
        $classes = SchoolClass::where('school_id', $school->id)->with('sections')->get();
        $subjects = Subject::where('school_id', $school->id)->get();

        if ($classes->isEmpty() || $subjects->isEmpty()) {
            $this->command->error('No classes or subjects found for this school!');
            return;
        }

        // Print what we found
        foreach ($classes as $class) {
            $sectionNames = $class->sections->pluck('name')->implode(', ');
            $this->command->info("  Class: {$class->name} | Sections: {$sectionNames}");
        }
        $this->command->info("  Subjects: " . $subjects->pluck('name')->implode(', '));

        // Sample questions per subject
        $questionSets = [
            'Mathematics' => [
                ['question' => 'What is 15 × 12?', 'options' => ['A' => '170', 'B' => '180', 'C' => '190', 'D' => '160'], 'correct_answer' => 'B', 'marks' => 2],
                ['question' => 'What is the square root of 144?', 'options' => ['A' => '11', 'B' => '13', 'C' => '12', 'D' => '14'], 'correct_answer' => 'C', 'marks' => 2],
                ['question' => 'If x + 5 = 12, what is x?', 'options' => ['A' => '5', 'B' => '6', 'C' => '7', 'D' => '8'], 'correct_answer' => 'C', 'marks' => 1],
                ['question' => 'What is the area of a rectangle with length 8cm and width 5cm?', 'options' => ['A' => '13 cm²', 'B' => '40 cm²', 'C' => '26 cm²', 'D' => '45 cm²'], 'correct_answer' => 'B', 'marks' => 2],
                ['question' => 'What is 3/4 + 1/4?', 'options' => ['A' => '1/2', 'B' => '3/4', 'C' => '1', 'D' => '4/4'], 'correct_answer' => 'C', 'marks' => 1],
            ],
            'Science' => [
                ['question' => 'What is the chemical symbol for water?', 'options' => ['A' => 'O2', 'B' => 'H2O', 'C' => 'CO2', 'D' => 'NaCl'], 'correct_answer' => 'B', 'marks' => 1],
                ['question' => 'Which planet is closest to the Sun?', 'options' => ['A' => 'Venus', 'B' => 'Earth', 'C' => 'Mercury', 'D' => 'Mars'], 'correct_answer' => 'C', 'marks' => 1],
                ['question' => 'What is the powerhouse of the cell?', 'options' => ['A' => 'Nucleus', 'B' => 'Ribosome', 'C' => 'Mitochondria', 'D' => 'Golgi Body'], 'correct_answer' => 'C', 'marks' => 2],
                ['question' => 'What gas do plants absorb from the atmosphere?', 'options' => ['A' => 'Oxygen', 'B' => 'Nitrogen', 'C' => 'Hydrogen', 'D' => 'Carbon Dioxide'], 'correct_answer' => 'D', 'marks' => 1],
                ['question' => 'What is the boiling point of water in Celsius?', 'options' => ['A' => '90°C', 'B' => '100°C', 'C' => '110°C', 'D' => '120°C'], 'correct_answer' => 'B', 'marks' => 1],
            ],
            'English' => [
                ['question' => 'Which of these is a noun?', 'options' => ['A' => 'Run', 'B' => 'Beautiful', 'C' => 'Happiness', 'D' => 'Quickly'], 'correct_answer' => 'C', 'marks' => 1],
                ['question' => 'What is the past tense of "go"?', 'options' => ['A' => 'Goed', 'B' => 'Gone', 'C' => 'Went', 'D' => 'Going'], 'correct_answer' => 'C', 'marks' => 1],
                ['question' => 'Which sentence is correct?', 'options' => ['A' => 'He go to school', 'B' => 'He goes to school', 'C' => 'He going to school', 'D' => 'He goed to school'], 'correct_answer' => 'B', 'marks' => 2],
                ['question' => 'What is the plural of "child"?', 'options' => ['A' => 'Childs', 'B' => 'Childrens', 'C' => 'Children', 'D' => 'Childies'], 'correct_answer' => 'C', 'marks' => 1],
                ['question' => 'Choose the synonym of "happy":', 'options' => ['A' => 'Sad', 'B' => 'Joyful', 'C' => 'Angry', 'D' => 'Tired'], 'correct_answer' => 'B', 'marks' => 1],
            ],
        ];

        // Generic fallback questions if subject doesn't match
        $genericQuestions = [
            ['question' => 'What is the capital of India?', 'options' => ['A' => 'Mumbai', 'B' => 'New Delhi', 'C' => 'Kolkata', 'D' => 'Chennai'], 'correct_answer' => 'B', 'marks' => 1],
            ['question' => 'How many continents are there?', 'options' => ['A' => '5', 'B' => '6', 'C' => '7', 'D' => '8'], 'correct_answer' => 'C', 'marks' => 1],
            ['question' => 'What color is the sky on a clear day?', 'options' => ['A' => 'Green', 'B' => 'Blue', 'C' => 'Red', 'D' => 'Yellow'], 'correct_answer' => 'B', 'marks' => 1],
            ['question' => 'How many days are in a leap year?', 'options' => ['A' => '364', 'B' => '365', 'C' => '366', 'D' => '367'], 'correct_answer' => 'C', 'marks' => 1],
            ['question' => 'Which animal is known as the king of the jungle?', 'options' => ['A' => 'Tiger', 'B' => 'Elephant', 'C' => 'Lion', 'D' => 'Bear'], 'correct_answer' => 'C', 'marks' => 1],
        ];

        $questionsCreated = 0;
        $examsCreated = 0;

        // For each class, seed questions and create an exam
        foreach ($classes as $class) {
            if ($class->sections->isEmpty()) {
                $this->command->warn("  Skipping class {$class->name} — no sections.");
                continue;
            }

            // Pick the first 2 subjects for this class
            $classSubjects = $subjects->take(2);

            foreach ($classSubjects as $subject) {
                // Find matching question set or use generic
                $matchedKey = collect($questionSets)->keys()->first(function ($key) use ($subject) {
                    return stripos($subject->name, $key) !== false;
                });
                $questions = $matchedKey ? $questionSets[$matchedKey] : $genericQuestions;

                // Seed the questions into the question bank
                $questionIds = [];
                foreach ($questions as $q) {
                    $qb = QuestionBank::create([
                        'school_id' => $school->id,
                        'school_class_id' => $class->id,
                        'subject_id' => $subject->id,
                        'question' => $q['question'],
                        'options' => $q['options'],
                        'correct_answer' => $q['correct_answer'],
                        'marks' => $q['marks'],
                    ]);
                    $questionIds[] = $qb->id;
                    $questionsCreated++;
                }

                // Create an online exam for the first section of this class
                $section = $class->sections->first();
                $totalMarks = collect($questions)->sum('marks');

                $exam = OnlineExam::create([
                    'school_id' => $school->id,
                    'school_class_id' => $class->id,
                    'section_id' => $section->id,
                    'subject_id' => $subject->id,
                    'title' => "{$subject->name} Quiz - {$class->name}",
                    'duration_minutes' => 30,
                    'start_time' => Carbon::now()->subMinutes(5),
                    'end_time' => Carbon::now()->addHours(24),
                    'total_marks' => $totalMarks,
                    'passing_marks' => (int) ceil($totalMarks * 0.4),
                    'status' => 'active',
                ]);

                // Attach questions to the exam via pivot table
                $exam->questions()->attach($questionIds);
                $examsCreated++;

                $this->command->info("  ✓ Created exam: '{$exam->title}' ({$section->name}) with " . count($questionIds) . " questions");
            }
        }

        $this->command->info("\n✅ Done! Created {$questionsCreated} questions and {$examsCreated} exams.");
    }
}
