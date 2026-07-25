<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Syllabus;
use App\Models\StudyMaterial;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\LiveClass;
use App\Models\AcademicSession;
use Carbon\Carbon;

class StudyCenterTestSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================================
        // DISCOVER EXISTING DATA
        // =====================================================================
        $school = School::first();
        if (!$school) {
            $this->command->error('❌ No school found! Please create a school first.');
            return;
        }
        $schoolId = $school->id;
        $this->command->info("🏫 School: {$school->name} (ID: {$schoolId})");

        // Get first class with sections and subjects
        $class = SchoolClass::first();
        if (!$class) {
            $this->command->error('❌ No classes found! Please create classes first.');
            return;
        }

        $section = Section::where('school_class_id', $class->id)->first();
        if (!$section) {
            $this->command->error("❌ No sections for class {$class->name}! Please create sections first.");
            return;
        }

        // Get subjects linked to this class via class_subject pivot
        $subjects = Subject::whereHas('schoolClasses', function ($q) use ($class) {
            $q->where('school_class_id', $class->id);
        })->get();

        if ($subjects->isEmpty()) {
            $this->command->error("❌ No subjects linked to class {$class->name}! Please assign subjects first.");
            return;
        }

        // Get a staff member (teacher)
        $staff = Staff::whereHas('user')->first();
        if (!$staff) {
            $this->command->error('❌ No staff with user account found!');
            return;
        }

        // Get active students
        $students = Student::where('status', 'active')->take(5)->get();

        $this->command->info("📋 Class: {$class->name} | Section: {$section->name}");
        $this->command->info("📚 Subjects: " . $subjects->pluck('name')->implode(', '));
        $this->command->info("👨‍🏫 Staff: {$staff->user->name} (ID: {$staff->id})");
        $this->command->info("👨‍🎓 Active Students: {$students->count()}");
        $this->command->newLine();

        // =====================================================================
        // 1. SYLLABUS
        // =====================================================================
        $syllabusData = [
            [
                'subject_index' => 0, // first subject
                'units' => [
                    [
                        'title' => 'Unit 1: Introduction & Fundamentals',
                        'description' => 'Core concepts and foundation topics',
                        'children' => [
                            ['title' => 'Chapter 1: Getting Started', 'description' => 'Overview and basic concepts'],
                            ['title' => 'Chapter 2: Core Principles', 'description' => 'Fundamental principles and theories'],
                            ['title' => 'Chapter 3: Basic Applications', 'description' => 'Practical applications of fundamentals'],
                        ]
                    ],
                    [
                        'title' => 'Unit 2: Advanced Topics',
                        'description' => 'Building on the fundamentals',
                        'children' => [
                            ['title' => 'Chapter 4: Advanced Concepts', 'description' => 'Deep dive into advanced theory'],
                            ['title' => 'Chapter 5: Real-World Problems', 'description' => 'Problem solving and analysis'],
                        ]
                    ],
                ],
            ],
        ];

        // If there's a second subject, add syllabus for it too
        if ($subjects->count() >= 2) {
            $syllabusData[] = [
                'subject_index' => 1,
                'units' => [
                    [
                        'title' => 'Part A: Theory',
                        'description' => 'Theoretical foundations',
                        'children' => [
                            ['title' => 'Lesson 1: Introduction to Theory', 'description' => 'Basic theoretical concepts'],
                            ['title' => 'Lesson 2: Models and Frameworks', 'description' => 'Key models'],
                        ]
                    ],
                ],
            ];
        }

        $syllabusCount = 0;
        $createdSyllabuses = [];
        foreach ($syllabusData as $data) {
            $subject = $subjects[$data['subject_index']];
            $order = 1;
            foreach ($data['units'] as $unit) {
                $parent = Syllabus::firstOrCreate(
                    ['school_id' => $schoolId, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'title' => $unit['title']],
                    ['description' => $unit['description'], 'order' => $order++, 'parent_id' => null]
                );
                $createdSyllabuses[] = $parent;
                $syllabusCount++;

                $childOrder = 1;
                foreach ($unit['children'] as $child) {
                    $childSyllabus = Syllabus::firstOrCreate(
                        ['school_id' => $schoolId, 'school_class_id' => $class->id, 'subject_id' => $subject->id, 'title' => $child['title']],
                        ['description' => $child['description'], 'order' => $childOrder++, 'parent_id' => $parent->id]
                    );
                    $createdSyllabuses[] = $childSyllabus;
                    $syllabusCount++;
                }
            }
        }
        $this->command->info("✅ Syllabus items seeded: {$syllabusCount}");

        // =====================================================================
        // 2. STUDY MATERIALS
        // =====================================================================
        $materialCount = 0;

        // Materials linked to syllabus topics
        foreach ($createdSyllabuses as $syllabus) {
            // Only add materials to child topics (not parent units)
            if ($syllabus->parent_id !== null) {
                StudyMaterial::firstOrCreate(
                    ['school_id' => $schoolId, 'subject_id' => $syllabus->subject_id, 'title' => "Notes: {$syllabus->title}"],
                    ['syllabus_id' => $syllabus->id, 'type' => 'video_link', 'content' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']
                );
                $materialCount++;
            }
        }

        // General materials (not linked to syllabus)
        $firstSubject = $subjects->first();
        StudyMaterial::firstOrCreate(
            ['school_id' => $schoolId, 'subject_id' => $firstSubject->id, 'title' => 'Reference Guide - Complete'],
            ['syllabus_id' => null, 'type' => 'other_link', 'content' => 'https://en.wikipedia.org/wiki/Education']
        );
        $materialCount++;

        StudyMaterial::firstOrCreate(
            ['school_id' => $schoolId, 'subject_id' => $firstSubject->id, 'title' => 'Practice Worksheet Set 1'],
            ['syllabus_id' => null, 'type' => 'other_link', 'content' => 'https://example.com/worksheet1.pdf']
        );
        $materialCount++;

        $this->command->info("✅ Study materials seeded: {$materialCount}");

        // =====================================================================
        // 3. HOMEWORK
        // =====================================================================
        $homeworkItems = [
            [
                'title' => 'Complete Chapter 1 Exercises',
                'description' => 'Solve all exercises from Chapter 1 (Q1-Q10). Show all working steps.',
                'due_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
            ],
            [
                'title' => 'Write an Essay on Core Principles',
                'description' => 'Write a 500-word essay on the core principles discussed in Chapter 2.',
                'due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
            ],
            [
                'title' => 'Past Homework — Revision Questions',
                'description' => 'Answer the revision questions from Unit 1.',
                'due_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
            ],
        ];

        $createdHomework = [];
        foreach ($homeworkItems as $hw) {
            $homework = Homework::firstOrCreate(
                ['school_id' => $schoolId, 'title' => $hw['title'], 'school_class_id' => $class->id],
                [
                    'section_id' => $section->id,
                    'subject_id' => $firstSubject->id,
                    'staff_id' => $staff->id,
                    'description' => $hw['description'],
                    'due_date' => $hw['due_date'],
                ]
            );
            $createdHomework[] = $homework;
        }
        $this->command->info("✅ Homework seeded: " . count($createdHomework));

        // =====================================================================
        // 4. HOMEWORK SUBMISSIONS (for the past-due homework)
        // =====================================================================
        $submissionCount = 0;
        $pastHomework = $createdHomework[2] ?? null; // The past-due one

        if ($pastHomework && $students->isNotEmpty()) {
            foreach ($students->take(3) as $student) {
                HomeworkSubmission::firstOrCreate(
                    ['homework_id' => $pastHomework->id, 'student_id' => $student->id],
                    [
                        'description' => 'My homework submission for revision questions.',
                        'file_path' => 'homework_submissions/test_submission.pdf',
                        'submitted_at' => Carbon::now()->subDays(6),
                    ]
                );
                $submissionCount++;
            }
        }
        $this->command->info("✅ Homework submissions seeded: {$submissionCount}");

        // =====================================================================
        // 5. LIVE CLASSES
        // =====================================================================
        $liveClassData = [
            // Upcoming classes
            [
                'title' => 'Introduction to Unit 2 — Live Lecture',
                'start_time' => Carbon::now()->addDays(1)->setHour(10)->setMinute(0),
                'duration_minutes' => 45,
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
                'description' => 'Meeting ID: 123 456 7890, Passcode: study2025',
            ],
            [
                'title' => 'Doubt Clearing Session — Chapter 3',
                'start_time' => Carbon::now()->addDays(3)->setHour(14)->setMinute(30),
                'duration_minutes' => 30,
                'meeting_link' => 'https://zoom.us/j/1234567890',
                'description' => 'Open session for all chapter 3 doubts',
            ],
            // Past classes
            [
                'title' => 'Chapter 1 Recap — Recorded',
                'start_time' => Carbon::now()->subDays(3)->setHour(11)->setMinute(0),
                'duration_minutes' => 40,
                'meeting_link' => 'https://meet.google.com/old-session',
                'description' => 'Full recap of Chapter 1',
                'recording_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ],
            [
                'title' => 'Unit 1 Test Preparation',
                'start_time' => Carbon::now()->subDays(7)->setHour(9)->setMinute(0),
                'duration_minutes' => 60,
                'meeting_link' => 'https://zoom.us/j/9876543210',
                'description' => 'Prepare for the upcoming unit test',
                'recording_link' => null,
            ],
        ];

        $liveClassCount = 0;
        // Use second subject if available for variety
        $liveSubject = $subjects->count() >= 2 ? $subjects[1] : $firstSubject;

        foreach ($liveClassData as $lc) {
            LiveClass::firstOrCreate(
                ['school_id' => $schoolId, 'title' => $lc['title']],
                [
                    'school_class_id' => $class->id,
                    'section_id' => $section->id,
                    'staff_id' => $staff->id,
                    'subject_id' => $liveSubject->id,
                    'start_time' => $lc['start_time'],
                    'duration_minutes' => $lc['duration_minutes'],
                    'meeting_link' => $lc['meeting_link'],
                    'description' => $lc['description'],
                    'recording_link' => $lc['recording_link'] ?? null,
                ]
            );
            $liveClassCount++;
        }
        $this->command->info("✅ Live classes seeded: {$liveClassCount}");

        // =====================================================================
        // SUMMARY
        // =====================================================================
        $this->command->newLine();
        $this->command->info('🎉 Study Center test data seeding complete!');
        $this->command->table(
            ['Category', 'Count'],
            [
                ['Syllabus Items', $syllabusCount],
                ['Study Materials', $materialCount],
                ['Homework', count($createdHomework)],
                ['Submissions', $submissionCount],
                ['Live Classes', $liveClassCount],
            ]
        );
    }
}
