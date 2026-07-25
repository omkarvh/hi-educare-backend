<?php

namespace Database\Seeders;

use App\Models\Classwork;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ClassworkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $school = School::first();
        if (!$school) return;

        $classes = SchoolClass::where('school_id', $school->id)->take(3)->get();
        $staff = Staff::where('school_id', $school->id)->whereHas('user', function ($q) {
            $q->whereHas('roles', fn($r) => $r->where('name', 'teacher'));
        })->inRandomOrder()->first();

        if (!$staff) {
            $staff = Staff::where('school_id', $school->id)->first();
        }

        if (!$staff || $classes->isEmpty()) return;

        $types = ['classwork', 'logbook', 'notes'];

        foreach ($classes as $class) {
            $sections = Section::where('school_class_id', $class->id)->get();
            $subjects = $class->subjects; // Using the relationship

            if ($sections->isEmpty() || $subjects->isEmpty()) continue;

            foreach ($sections as $section) {
                foreach ($subjects as $subject) {
                    // Seed 5 recent classworks per subject per section
                    for ($i = 0; $i < 5; $i++) {
                        $type = $types[array_rand($types)];
                        Classwork::create([
                            'school_id' => $school->id,
                            'school_class_id' => $class->id,
                            'section_id' => $section->id,
                            'subject_id' => ($type === 'logbook' && rand(0, 1) === 0) ? null : $subject->id,
                            'staff_id' => $staff->id,
                            'type' => $type,
                            'date' => Carbon::now()->subDays(rand(1, 14))->format('Y-m-d'),
                            'topic' => 'Chapter ' . rand(1, 10) . ' - ' . \Str::words(fake()->sentence(), 3, ''),
                            'content' => '<p>' . fake()->paragraph(3) . '</p><ul><li>' . fake()->word() . '</li><li>' . fake()->word() . '</li></ul>',
                            'attachments' => [], // No physical files for seed to keep it clean
                        ]);
                    }
                }
            }
        }
    }
}
