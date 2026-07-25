<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Models\School;
use App\Models\User;
use App\Models\Staff;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Plan;
use Faker\Factory as Faker;
use Illuminate\Support\Str;

class HighScaleTestSeeder extends Seeder
{
    private const PASSWORD = 'password123';
    private $faker;

    private array $schoolConfigs = [
        [
            'slug'       => 'demo-alpha',
            'name'       => 'Demo Alpha International',
            'short_name' => 'DAI',
            'email'      => 'info@demoalpha.test',
            'phone'      => '9900000001',
            'address'    => 'Alpha Tower, Innovation City',
            'student_count' => 1200,
        ],
        [
            'slug'       => 'demo-beta',
            'name'       => 'Demo Beta Performance School',
            'short_name' => 'DBPS',
            'email'      => 'info@demobeta.test',
            'phone'      => '9900000002',
            'address'    => 'Beta Campus, Tech Hub',
            'student_count' => 1050,
        ],
    ];

    private array $classNames = [
        'Class 1',
        'Class 2',
        'Class 3',
        'Class 4',
        'Class 5',
        'Class 6',
        'Class 7',
        'Class 8',
        'Class 9',
        'Class 10',
        'Class 11',
        'Class 12'
    ];

    private array $sectionNames = ['A', 'B', 'C', 'D'];

    private array $subjectConfigs = [
        ['name' => 'Mathematics',     'code' => 'MATH'],
        ['name' => 'English',         'code' => 'ENG'],
        ['name' => 'Science',         'code' => 'SCI'],
        ['name' => 'Social Studies',  'code' => 'SST'],
        ['name' => 'Physical Ed',     'code' => 'PE'],
        ['name' => 'Computer Science', 'code' => 'CS'],
    ];

    public function __construct()
    {
        $this->faker = Faker::create();
    }

    public function run(): void
    {
        $plan = Plan::first();

        foreach ($this->schoolConfigs as $config) {
            $this->command->newLine();
            $this->command->info("🚀 Seeding High-Scale School: {$config['name']}");

            $school = $this->seedSchool($config, $plan);
            $session = $this->seedAcademicSession($school);
            $subjects = $this->seedSubjects($school, $config['slug']);
            $classes = $this->seedClasses($school, $config['slug']);
            $this->assignSubjectsToClasses($classes, $subjects);
            $teachers = $this->seedTeachers($school, $config['slug']);
            $this->seedStudents($school, $session, $classes, $subjects, $teachers, $config);

            $this->command->info("✅ {$config['name']} seeding complete.");
        }

        $this->command->newLine();
        $this->command->info('🎉 HighScaleTestSeeder execution finished!');
    }

    private function seedSchool(array $config, ?Plan $plan): School
    {
        $school = School::firstOrCreate(
            ['slug' => $config['slug']],
            [
                'name'            => $config['name'],
                'short_name'      => $config['short_name'],
                'email'           => $config['email'],
                'phone'           => $config['phone'],
                'address'         => $config['address'],
                'status'          => 'active',
                'plan_id'         => $plan?->id,
                'subscription_ends_at' => Carbon::now()->addYears(2),
                'currency_symbol' => '$',
                'currency_code'   => 'USD',
                'school_code'     => strtoupper($config['slug']),
                'principal_name'  => $this->faker->name,
            ]
        );

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@' . $config['slug'] . '.test'],
            [
                'name'              => $config['name'] . ' Admin',
                'password'          => Hash::make(self::PASSWORD),
                'user_type'         => 'school_admin',
                'school_id'         => $school->id,
                'email_verified_at' => now(),
            ]
        );

        if (!$adminUser->hasRole('school_admin')) {
            $adminUser->assignRole('school_admin');
        }

        return $school;
    }

    private function seedAcademicSession(School $school): AcademicSession
    {
        return AcademicSession::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025-2026'],
            ['is_current' => true]
        );
    }

    private function seedSubjects(School $school, string $slug): array
    {
        $subjects = [];
        foreach ($this->subjectConfigs as $s) {
            $subjects[] = Subject::firstOrCreate(
                ['school_id' => $school->id, 'subject_code' => $s['code'] . '-' . strtoupper($slug)],
                [
                    'name' => $s['name'],
                    'type' => 'compulsory',
                ]
            );
        }
        return $subjects;
    }

    private function seedClasses(School $school, string $slug): array
    {
        $result = [];
        foreach ($this->classNames as $className) {
            $class = SchoolClass::firstOrCreate(
                ['school_id' => $school->id, 'name' => $className]
            );

            $sections = [];
            foreach ($this->sectionNames as $sectionName) {
                $sections[] = Section::firstOrCreate(
                    ['school_id' => $school->id, 'school_class_id' => $class->id, 'name' => $sectionName]
                );
            }

            $result[] = ['class' => $class, 'sections' => $sections];
        }
        return $result;
    }

    private function assignSubjectsToClasses(array $classData, array $subjects): void
    {
        $subjectIds = collect($subjects)->pluck('id')->toArray();
        foreach ($classData as $item) {
            $item['class']->subjects()->syncWithoutDetaching($subjectIds);
        }
    }

    private function seedTeachers(School $school, string $slug): array
    {
        $teachers = [];
        // Seed 40 teachers per high-scale school
        for ($i = 1; $i <= 40; $i++) {
            $email = "teacher{$i}@{$slug}.test";
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'              => $this->faker->name,
                    'password'          => Hash::make(self::PASSWORD),
                    'user_type'         => 'teacher',
                    'school_id'         => $school->id,
                    'email_verified_at' => now(),
                ]
            );

            if (!$user->hasRole('teacher')) {
                $user->assignRole('teacher');
            }

            $teachers[] = Staff::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'school_id'   => $school->id,
                    'designation' => 'Teacher',
                    'department'  => 'Academic',
                    'phone'       => $this->faker->phoneNumber,
                    'gender'      => $this->faker->randomElement(['Male', 'Female']),
                    'date_of_joining' => now()->subYears(rand(1, 5)),
                ]
            );
        }
        return $teachers;
    }

    private function seedStudents(
        School $school,
        AcademicSession $session,
        array $classes,
        array $subjects,
        array $teachers,
        array $config
    ): void {
        $totalToSeed = $config['student_count'];
        $seeded = 0;

        $this->command->getOutput()->progressStart($totalToSeed);

        // Group sections for easier random assignment
        $allSections = [];
        foreach ($classes as $classData) {
            foreach ($classData['sections'] as $section) {
                $allSections[] = [
                    'class_id' => $classData['class']->id,
                    'section_id' => $section->id
                ];
            }
        }

        // Chunk student creation to manage memory
        $chunkSize = 100;
        while ($seeded < $totalToSeed) {
            $batchSize = min($chunkSize, $totalToSeed - $seeded);

            for ($i = 0; $i < $batchSize; $i++) {
                $sectionInfo = $this->faker->randomElement($allSections);
                $admNo = strtoupper($config['short_name']) . '-' . (2025000 + $seeded + 1);

                // 1. Create User first
                $email = strtolower($admNo) . '@' . $config['slug'] . '.test';
                $user = User::create([
                    'school_id' => $school->id,
                    'name' => $this->faker->name,
                    'email' => $email,
                    'password' => Hash::make('student123'),
                    'user_type' => 'student',
                    'email_verified_at' => now(),
                ]);

                // 2. Create Student linked to User
                $student = Student::create([
                    'school_id'    => $school->id,
                    'user_id'      => $user->id,
                    'admission_no' => $admNo,
                    'roll_no'      => ($seeded % 40) + 1,
                    'first_name'   => $this->faker->firstName,
                    'last_name'    => $this->faker->lastName,
                    'gender'       => $this->faker->randomElement(['Male', 'Female']),
                    'date_of_birth' => Carbon::now()->subYears(rand(6, 18))->format('Y-m-d'),
                    'father_name'  => $this->faker->name('male'),
                    'father_phone' => $this->faker->phoneNumber,
                    'status'       => 'active',
                ]);

                // 3. Enroll in Session
                StudentSession::create([
                    'student_id'          => $student->id,
                    'academic_session_id' => $session->id,
                    'school_class_id'    => $sectionInfo['class_id'],
                    'section_id'         => $sectionInfo['section_id'],
                    'status'             => 'active',
                ]);

                $seeded++;
                $this->command->getOutput()->progressAdvance();
            }
        }

        $this->command->getOutput()->progressFinish();
        $this->command->info("  → Successfully seeded {$seeded} students with user accounts.");
    }
}
