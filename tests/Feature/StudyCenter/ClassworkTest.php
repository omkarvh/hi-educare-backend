<?php

namespace Tests\Feature\StudyCenter;

use App\Models\Classwork;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClassworkTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $school;
    protected $adminUser;
    protected $teacherUser;
    protected $parentUser;
    protected $studentUser;
    protected $schoolClass;
    protected $section;
    protected $subject;
    protected $staff;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->school = School::factory()->create();
        
        // Admin
        $this->adminUser = User::factory()->create(['school_id' => $this->school->id]);
        $this->adminUser->assignRole('school_admin');
        
        // Teacher
        $this->teacherUser = User::factory()->create(['school_id' => $this->school->id]);
        $this->teacherUser->assignRole('teacher');
        $this->staff = Staff::factory()->create(['user_id' => $this->teacherUser->id, 'school_id' => $this->school->id]);
        
        // Parent
        $this->parentUser = User::factory()->create(['school_id' => $this->school->id]);
        $this->parentUser->assignRole('parent');
        $parentRecord = \App\Models\Guardian::factory()->create(['user_id' => $this->parentUser->id, 'school_id' => $this->school->id]);

        // Student
        $this->studentUser = User::factory()->create(['school_id' => $this->school->id]);
        $this->studentUser->assignRole('student');
        $studentRecord = Student::factory()->create(['user_id' => $this->studentUser->id, 'school_id' => $this->school->id, 'parent_id' => $parentRecord->id]);

        // Academics setup
        $this->schoolClass = SchoolClass::factory()->create(['school_id' => $this->school->id]);
        $this->section = Section::factory()->create(['school_class_id' => $this->schoolClass->id]);
        $this->subject = Subject::factory()->create(['school_id' => $this->school->id]);
        $this->schoolClass->subjects()->attach($this->subject);

        // Active Session
        $session = \App\Models\AcademicSession::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
        \App\Models\StudentSession::factory()->create([
            'student_id' => $studentRecord->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
        ]);
        
        // Ensure admin has permission
        $role = Role::where('name', 'school_admin')->first();
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'study.classwork.manage']);
        $role->givePermissionTo('study.classwork.manage');
    }

    public function test_admin_can_view_classwork_index()
    {
        $response = $this->actingAs($this->adminUser)->get(route('school.study-center.classwork.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_store_classwork_with_attachments()
    {
        Storage::fake('public');

        $file1 = UploadedFile::fake()->create('notes.pdf', 100);
        $file2 = UploadedFile::fake()->image('board.jpg');

        $data = [
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'staff_id' => $this->staff->id,
            'type' => 'classwork',
            'date' => now()->format('Y-m-d'),
            'topic' => 'Test Topic',
            'content' => 'Test Content',
            'files' => [$file1, $file2]
        ];

        $response = $this->actingAs($this->adminUser)->post(route('school.study-center.classwork.store'), $data);
        $response->assertRedirect(route('school.study-center.classwork.index'));

        $this->assertDatabaseHas('classworks', [
            'topic' => 'Test Topic',
            'type' => 'classwork'
        ]);

        $classwork = Classwork::first();
        $this->assertCount(2, $classwork->attachments);
        Storage::disk('public')->assertExists($classwork->attachments[0]);
    }

    public function test_parent_can_view_classwork_on_web_portal()
    {
        // Add active_student_id to session simulating parent switching child
        session(['active_student_id' => Student::first()->id]);

        Classwork::create([
            'school_id' => $this->school->id,
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'staff_id' => $this->staff->id,
            'type' => 'logbook',
            'date' => now()->format('Y-m-d'),
            'topic' => 'Parent View Topic',
            'content' => 'Parent View Content',
            'attachments' => []
        ]);

        $response = $this->actingAs($this->parentUser)->get(route('parent.study-center.classwork'));
        
        $response->assertStatus(200);
        $response->assertSee('Parent View Topic');
    }

    public function test_staff_can_store_classwork_via_api()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('notes.png');

        $data = [
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'subject_id' => $this->subject->id,
            'type' => 'notes',
            'date' => now()->format('Y-m-d'),
            'topic' => 'API Topic',
            'content' => 'API Content',
            'files' => [$file]
        ];

        $response = $this->actingAs($this->teacherUser, 'sanctum')->postJson('/api/v1/staff/study-center/classwork', $data);
        
        $response->assertStatus(201);
        $this->assertDatabaseHas('classworks', [
            'topic' => 'API Topic',
            'staff_id' => $this->staff->id
        ]);
    }

    public function test_admin_can_store_logbook_without_subject()
    {
        $data = [
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'staff_id' => $this->staff->id,
            'type' => 'logbook',
            'date' => now()->format('Y-m-d'),
            'topic' => 'Daily Class Logbook',
            'content' => 'Today we covered general activities.',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('school.study-center.classwork.store'), $data);
        $response->assertRedirect(route('school.study-center.classwork.index'));

        $this->assertDatabaseHas('classworks', [
            'topic' => 'Daily Class Logbook',
            'type' => 'logbook',
            'subject_id' => null,
        ]);
    }

    public function test_staff_can_store_logbook_without_subject_via_api()
    {
        $data = [
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'type' => 'logbook',
            'date' => now()->format('Y-m-d'),
            'topic' => 'API Logbook No Subject',
            'content' => 'Class-wide daily entry.',
        ];

        $response = $this->actingAs($this->teacherUser, 'sanctum')->postJson('/api/v1/staff/study-center/classwork', $data);
        $response->assertStatus(201);

        $this->assertDatabaseHas('classworks', [
            'topic' => 'API Logbook No Subject',
            'type' => 'logbook',
            'subject_id' => null,
        ]);
    }

    public function test_classwork_type_still_requires_subject()
    {
        $data = [
            'school_class_id' => $this->schoolClass->id,
            'section_id' => $this->section->id,
            'staff_id' => $this->staff->id,
            'type' => 'classwork',
            'date' => now()->format('Y-m-d'),
            'topic' => 'Missing Subject Classwork',
            'content' => 'This should fail validation.',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('school.study-center.classwork.store'), $data);
        $response->assertSessionHasErrors('subject_id');

        $this->assertDatabaseMissing('classworks', [
            'topic' => 'Missing Subject Classwork',
        ]);
    }
}
