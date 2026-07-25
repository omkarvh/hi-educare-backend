<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\School;
use App\Models\Staff;
use App\Models\Classwork;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ClassworkUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload()
    {
        Storage::fake('public');
        
        $school = School::factory()->create();
        $user = User::factory()->create(['school_id' => $school->id, 'type' => 'school']);
        $schoolClass = SchoolClass::factory()->create(['school_id' => $school->id]);
        $section = Section::factory()->create(['school_class_id' => $schoolClass->id]);
        $subject = Subject::factory()->create(['school_class_id' => $schoolClass->id]);
        $staff = Staff::factory()->create(['school_id' => $school->id]);

        $classwork = Classwork::create([
            'school_id' => $school->id,
            'school_class_id' => $schoolClass->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'staff_id' => $staff->id,
            'type' => 'classwork',
            'date' => '2026-06-01',
            'topic' => 'Test Topic',
            'content' => 'Test Content',
        ]);

        $file = UploadedFile::fake()->create('test.pdf', 100);

        $response = $this->actingAs($user)->put(route('school.study-center.classwork.update', $classwork->id), [
            'school_class_id' => $schoolClass->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'staff_id' => $staff->id,
            'type' => 'classwork',
            'date' => '2026-06-01',
            'topic' => 'Test Topic Updated',
            'content' => 'Test Content',
            'files' => [$file],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('school.study-center.classwork.index'));

        $classwork->refresh();
        
        $this->assertIsArray($classwork->attachments);
        $this->assertCount(1, $classwork->attachments);
        
        Storage::disk('public')->assertExists($classwork->attachments[0]);
    }
}
