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

/**
 * MultiSchoolTestSeeder
 *
 * Creates 3 isolated schools with full academic structure for tenant-isolation testing.
 * Fully idempotent — safe to run multiple times (uses firstOrCreate throughout).
 *
 * Per school:
 *   - 1 school admin
 *   - 1 current academic session
 *   - 4 classes (Class 1–4), each with 2 sections (A, B)
 *   - 5 subjects (Math, English, Science, Social Studies, Hindi) — all compulsory
 *   - All 5 subjects assigned to all 4 classes (class_subject pivot)
 *   - 10 teachers + 3 non-teaching staff
 *   - 7 students per section = 56 students total per school
 *   - StudentSession records linking each student to their section + current session
 *   - section_subject_staff: 1 teacher assigned per subject per section
 *
 * Login credentials: password123
 * School A admin: admin@schoola.test
 * School B admin: admin@schoolb.test
 * School C admin: admin@schoolc.test
 */
class MultiSchoolTestSeeder extends Seeder
{
    private const PASSWORD = 'password123';

    private array $schoolConfigs = [
        [
            'slug'       => 'schoola',
            'name'       => 'Greenfield Academy',
            'short_name' => 'GFA',
            'email'      => 'info@schoola.test',
            'phone'      => '9800000001',
            'address'    => '123 Green Street, City A',
        ],
        [
            'slug'       => 'schoolb',
            'name'       => 'Sunrise International School',
            'short_name' => 'SIS',
            'email'      => 'info@schoolb.test',
            'phone'      => '9800000002',
            'address'    => '456 Sunrise Avenue, City B',
        ],
        [
            'slug'       => 'schoolc',
            'name'       => 'Horizon Public School',
            'short_name' => 'HPS',
            'email'      => 'info@schoolc.test',
            'phone'      => '9800000003',
            'address'    => '789 Horizon Road, City C',
        ],
    ];

    private array $classNames = ['Class 1', 'Class 2', 'Class 3', 'Class 4'];
    private array $sectionNames = ['A', 'B'];
    private array $subjectNames = [
        ['name' => 'Mathematics',     'code' => 'MATH'],
        ['name' => 'English',         'code' => 'ENG'],
        ['name' => 'Science',         'code' => 'SCI'],
        ['name' => 'Social Studies',  'code' => 'SST'],
        ['name' => 'Hindi',           'code' => 'HIN'],
    ];

    public function run(): void
    {
        // Disable SchoolScope for seeder context (no authenticated user)
        // We set school_id explicitly on every record.
        $plan = Plan::first();

        foreach ($this->schoolConfigs as $config) {
            $this->command->newLine();
            $this->command->info("━━━ Seeding: {$config['name']} ━━━");

            $school = $this->seedSchool($config, $plan);
            $session = $this->seedAcademicSession($school);
            $subjects = $this->seedSubjects($school, $config['slug']);
            $classes = $this->seedClasses($school, $config['slug']);
            $this->assignSubjectsToClasses($classes, $subjects);
            $teachers = $this->seedTeachers($school, $config['slug']);
            $this->seedNonTeachingStaff($school, $config['slug']);
            $this->seedStudentsAndEnroll($school, $session, $classes, $subjects, $teachers, $config['slug']);

            $this->command->info("✅ {$config['name']} complete.");
        }

        $this->command->newLine();
        $this->command->info('🎉 MultiSchoolTestSeeder complete!');
        $this->printLoginTable();
    }

    // =========================================================================
    // SCHOOL
    // =========================================================================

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
                'subscription_ends_at' => Carbon::now()->addYear(),
                'currency_symbol' => '₹',
                'currency_code'   => 'INR',
                'school_code'     => strtoupper($config['slug']),
                'principal_name'  => 'Dr. Principal ' . strtoupper($config['slug']),
            ]
        );

        // Create school admin user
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

        $this->command->info("  → School + Admin created (ID: {$school->id})");
        return $school;
    }

    // =========================================================================
    // ACADEMIC SESSION
    // =========================================================================

    private function seedAcademicSession(School $school): AcademicSession
    {
        // Ensure only one current session per school
        AcademicSession::where('school_id', $school->id)->update(['is_current' => false]);

        $session = AcademicSession::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025-2026'],
            ['is_current' => true]
        );

        // If it already existed, make sure it's current
        if (!$session->is_current) {
            $session->update(['is_current' => true]);
        }

        $this->command->info("  → Academic Session: {$session->name}");
        return $session;
    }

    // =========================================================================
    // SUBJECTS
    // =========================================================================

    private function seedSubjects(School $school, string $slug): array
    {
        $subjects = [];
        foreach ($this->subjectNames as $s) {
            $subjects[] = Subject::firstOrCreate(
                ['school_id' => $school->id, 'subject_code' => $s['code'] . '-' . strtoupper($slug)],
                [
                    'name'               => $s['name'],
                    'type'               => 'compulsory',
                    'elective_group_name' => null,
                ]
            );
        }
        $this->command->info('  → Subjects: ' . count($subjects));
        return $subjects;
    }

    // =========================================================================
    // CLASSES & SECTIONS
    // =========================================================================

    private function seedClasses(School $school, string $slug): array
    {
        $result = [];
        foreach ($this->classNames as $className) {
            $class = SchoolClass::firstOrCreate(
                ['school_id' => $school->id, 'name' => $className],
                ['coordinator_id' => null]
            );

            $sections = [];
            foreach ($this->sectionNames as $sectionName) {
                $sections[] = Section::firstOrCreate(
                    ['school_id' => $school->id, 'school_class_id' => $class->id, 'name' => $sectionName]
                );
            }

            $result[] = ['class' => $class, 'sections' => $sections];
        }
        $this->command->info('  → Classes: ' . count($result) . ' × ' . count($this->sectionNames) . ' sections');
        return $result;
    }

    // =========================================================================
    // ASSIGN SUBJECTS TO CLASSES (class_subject pivot)
    // =========================================================================

    private function assignSubjectsToClasses(array $classData, array $subjects): void
    {
        $subjectIds = collect($subjects)->pluck('id')->toArray();
        foreach ($classData as $item) {
            $item['class']->subjects()->sync($subjectIds);
        }
        $this->command->info('  → Subject→Class assignments: ' . (count($classData) * count($subjects)));
    }

    // =========================================================================
    // TEACHERS
    // =========================================================================

    private function seedTeachers(School $school, string $slug): array
    {
        $teacherNames = [
            'Amit Sharma',
            'Priya Patel',
            'Rahul Verma',
            'Sunita Gupta',
            'Vikram Singh',
            'Neha Joshi',
            'Arjun Nair',
            'Kavita Reddy',
            'Suresh Mehta',
            'Ananya Das',
        ];

        $designations = ['Senior Teacher', 'Junior Teacher', 'PGT', 'TGT', 'PRT'];
        $departments  = ['Mathematics', 'English', 'Science', 'Social Studies', 'Languages'];

        $teachers = [];
        foreach ($teacherNames as $i => $name) {
            $email = 'teacher' . ($i + 1) . '@' . $slug . '.test';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'              => $name . ' (' . strtoupper($slug) . ')',
                    'password'          => Hash::make(self::PASSWORD),
                    'user_type'         => 'teacher',
                    'school_id'         => $school->id,
                    'email_verified_at' => now(),
                ]
            );

            if (!$user->hasRole('teacher')) {
                $user->assignRole('teacher');
            }

            $staff = Staff::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'school_id'       => $school->id,
                    'designation'     => $designations[$i % count($designations)],
                    'department'      => $departments[$i % count($departments)],
                    'phone'           => '98' . str_pad($school->id * 100 + $i, 8, '0', STR_PAD_LEFT),
                    'gender'          => ($i % 2 === 0) ? 'Male' : 'Female',
                    'date_of_joining' => Carbon::now()->subMonths(rand(6, 48)),
                    'address'         => 'Teacher Quarters, ' . strtoupper($slug),
                ]
            );

            $teachers[] = $staff;
        }

        $this->command->info('  → Teachers: ' . count($teachers));
        return $teachers;
    }

    // =========================================================================
    // NON-TEACHING STAFF
    // =========================================================================

    private function seedNonTeachingStaff(School $school, string $slug): void
    {
        $nonTeachingData = [
            ['name' => 'Accountant',  'role' => 'accountant',  'designation' => 'Accountant'],
            ['name' => 'Librarian',   'role' => 'librarian',   'designation' => 'Librarian'],
            ['name' => 'Receptionist', 'role' => 'receptionist', 'designation' => 'Receptionist'],
        ];

        foreach ($nonTeachingData as $i => $data) {
            $email = $data['role'] . '@' . $slug . '.test';

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'              => $data['name'] . ' (' . strtoupper($slug) . ')',
                    'password'          => Hash::make(self::PASSWORD),
                    'user_type'         => $data['role'],
                    'school_id'         => $school->id,
                    'email_verified_at' => now(),
                ]
            );

            if (!$user->hasRole($data['role'])) {
                try {
                    $user->assignRole($data['role']);
                } catch (\Exception $e) {
                    // Role may not exist — skip silently
                }
            }

            Staff::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'school_id'       => $school->id,
                    'designation'     => $data['designation'],
                    'department'      => 'Administration',
                    'phone'           => '97' . str_pad($school->id * 100 + $i, 8, '0', STR_PAD_LEFT),
                    'gender'          => 'Male',
                    'date_of_joining' => Carbon::now()->subMonths(rand(3, 24)),
                    'address'         => 'Staff Quarters, ' . strtoupper($slug),
                ]
            );
        }

        $this->command->info('  → Non-teaching staff: ' . count($nonTeachingData));
    }

    // =========================================================================
    // STUDENTS + ENROLLMENT + TEACHER ASSIGNMENTS
    // =========================================================================

    private function seedStudentsAndEnroll(
        School $school,
        AcademicSession $session,
        array $classes,
        array $subjects,
        array $teachers,
        string $slug
    ): void {
        $studentCount   = 0;
        $enrollCount    = 0;
        $assignCount    = 0;
        $firstNames     = ['Aarav', 'Aisha', 'Arjun', 'Ananya', 'Rohan', 'Riya', 'Karan'];
        $lastNames      = ['Sharma', 'Patel', 'Verma', 'Gupta', 'Singh', 'Joshi', 'Nair'];
        $admissionCounter = DB::table('students')->where('school_id', $school->id)->count();

        foreach ($classes as $classIndex => $classData) {
            $class    = $classData['class'];
            $sections = $classData['sections'];

            foreach ($sections as $sectionIndex => $section) {

                // --- Assign 1 teacher per subject to this section ---
                foreach ($subjects as $subjectIndex => $subject) {
                    // Round-robin teacher assignment: teacher index = subjectIndex % 10
                    $teacher = $teachers[$subjectIndex % count($teachers)];

                    DB::table('section_subject_staff')->updateOrInsert(
                        [
                            'section_id' => $section->id,
                            'subject_id' => $subject->id,
                            'staff_id'   => $teacher->id,
                        ],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                    $assignCount++;
                }

                // --- Seed 7 students per section ---
                for ($s = 0; $s < 7; $s++) {
                    $admissionCounter++;
                    $firstName = $firstNames[$s];
                    $lastName  = $lastNames[($classIndex + $sectionIndex + $s) % count($lastNames)];
                    $admissionNo = strtoupper($slug) . '-' . str_pad($admissionCounter, 4, '0', STR_PAD_LEFT);

                    // Skip if admission number already exists
                    if (DB::table('students')->where('admission_no', $admissionNo)->exists()) {
                        // Find the existing student to enroll
                        $studentId = DB::table('students')->where('admission_no', $admissionNo)->value('id');
                    } else {
                        $studentId = DB::table('students')->insertGetId([
                            'school_id'    => $school->id,
                            'admission_no' => $admissionNo,
                            'roll_no'      => str_pad($s + 1, 2, '0', STR_PAD_LEFT),
                            'first_name'   => $firstName,
                            'last_name'    => $lastName . ' (' . strtoupper($slug) . ')',
                            'gender'       => ($s % 2 === 0) ? 'Male' : 'Female',
                            'date_of_birth' => Carbon::now()->subYears(rand(8, 16))->format('Y-m-d'),
                            'father_name'  => 'Mr. ' . $lastName . ' Sr.',
                            'father_phone' => '96' . str_pad($school->id * 1000 + $admissionCounter, 8, '0', STR_PAD_LEFT),
                            'current_address' => 'House ' . $admissionCounter . ', ' . strtoupper($slug) . ' Colony',
                            'status'       => 'active',
                            'created_at'   => now(),
                            'updated_at'   => now(),
                        ]);
                        $studentCount++;
                    }

                    // Enroll student in current session + class + section
                    DB::table('student_session')->updateOrInsert(
                        [
                            'student_id'          => $studentId,
                            'academic_session_id' => $session->id,
                        ],
                        [
                            'school_class_id' => $class->id,
                            'section_id'      => $section->id,
                            'status'          => 'active',
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]
                    );
                    $enrollCount++;
                }
            }
        }

        $this->command->info("  → Students created: {$studentCount} | Enrolled: {$enrollCount} | Teacher assignments: {$assignCount}");
    }

    // =========================================================================
    // SUMMARY TABLE
    // =========================================================================

    private function printLoginTable(): void
    {
        $this->command->newLine();
        $this->command->info('📋 Login Credentials (password: ' . self::PASSWORD . ')');
        $this->command->table(
            ['School', 'Role', 'Email'],
            [
                ['Greenfield Academy',          'School Admin', 'admin@schoola.test'],
                ['Greenfield Academy',          'Teacher 1',    'teacher1@schoola.test'],
                ['Sunrise International School', 'School Admin', 'admin@schoolb.test'],
                ['Sunrise International School', 'Teacher 1',    'teacher1@schoolb.test'],
                ['Horizon Public School',       'School Admin', 'admin@schoolc.test'],
                ['Horizon Public School',       'Teacher 1',    'teacher1@schoolc.test'],
            ]
        );
        $this->command->info('All passwords: ' . self::PASSWORD);
    }
}
