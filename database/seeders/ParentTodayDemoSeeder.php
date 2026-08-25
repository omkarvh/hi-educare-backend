<?php

namespace Database\Seeders;

use App\Models\GalleryAlbum;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Populates the parent app's "Today" home tab with believable demo content so
 * the screen never looks empty in a demo/QA build.
 *
 *   • Notices  — school-wide, so EVERY child sees them. A mix of urgent+recent
 *                (fills "Needs you" and "New this week") and a few older ones
 *                (exercises the fallback window in TodayService).
 *   • Homework — for the sections of children that actually have a parent login,
 *                with due dates today/tomorrow so they land in "Needs you".
 *   • Gallery  — a couple of published albums for "New this week".
 *
 * Idempotent: everything is tagged "Demo:" / marked, and each block is skipped
 * if its demo rows already exist, so re-running never duplicates.
 *
 *   php artisan db:seed --class=ParentTodayDemoSeeder
 */
class ParentTodayDemoSeeder extends Seeder
{
    public function run(): void
    {
        $school = \App\Models\School::first();
        if (! $school) {
            $this->command?->warn('No school found — nothing to seed.');

            return;
        }

        $this->seedNotices($school->id);
        $this->seedHomework($school->id);
        $this->seedGallery($school->id);

        $this->command?->info('Parent "Today" demo content seeded.');
    }

    private function seedNotices(int $schoolId): void
    {
        $already = Notice::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('title', 'like', 'Demo:%')
            ->exists();
        if ($already) {
            $this->command?->line('Notices: demo rows already present, skipping.');

            return;
        }

        // [title, content, priority, recipient_type, daysAgo]
        $rows = [
            ['Demo: Annual Day rehearsal this Friday', '<p>All parents are invited to the <strong>Annual Day rehearsal</strong> on Friday at 10:00 AM in the main hall. Kindly ensure your child brings their costume.</p>', 'urgent', 'all', 1],
            ['Demo: PTM schedule released', '<p>The Parent–Teacher Meeting schedule for this term is now available. Please check your child\'s slot and confirm your attendance.</p>', 'high', 'parents', 2],
            ['Demo: Library week — bring back borrowed books', '<p>It is Library Week. Please return any borrowed books by the end of this week to avoid a late fee.</p>', 'normal', 'all', 4],
            ['Demo: Winter uniform from next month', '<p>Winter uniform becomes compulsory from the 1st of next month. Uniforms are available at the school store.</p>', 'normal', 'parents', 6],
            // Older ones — these appear only via the fallback window.
            ['Demo: Fee structure for the new term', '<p>The revised fee structure for the new term has been published on the parent portal.</p>', 'normal', 'parents', 25],
            ['Demo: Independence Day celebration recap', '<p>Thank you to every family who joined our Independence Day celebration. Photos are in the gallery.</p>', 'normal', 'all', 40],
        ];

        foreach ($rows as [$title, $content, $priority, $recipient, $daysAgo]) {
            $notice = new Notice([
                'title' => $title,
                'content' => $content,
                'priority' => $priority,
                'recipient_type' => $recipient,
                'is_popup' => false,
                'published_at' => Carbon::now()->subDays($daysAgo)->setTime(9, 0),
            ]);
            // school_id is not fillable (BelongsToSchool auto-fills it, but only
            // when authenticated — a seeder is not), so set it directly.
            $notice->school_id = $schoolId;
            $notice->save();
        }

        $this->command?->line('Notices: seeded ' . count($rows) . '.');
    }

    private function seedHomework(int $schoolId): void
    {
        $already = Homework::where('school_id', $schoolId)
            ->where('title', 'like', 'Demo:%')
            ->exists();
        if ($already) {
            $this->command?->line('Homework: demo rows already present, skipping.');

            return;
        }

        $staff = Staff::where('school_id', $schoolId)->first();
        if (! $staff) {
            $this->command?->line('Homework: no staff to author it, skipping.');

            return;
        }

        // Only sections of children who have a parent login — those are the ones
        // a demo parent will actually open. De-duplicated to (class, section).
        $targets = [];
        Student::where('school_id', $schoolId)
            ->whereNotNull('guardian_email')
            ->limit(30)
            ->get()
            ->each(function (Student $s) use (&$targets) {
                $classId = $s->currentClassId();
                $sectionId = $s->currentSectionId();
                if ($classId && $sectionId) {
                    $targets["$classId-$sectionId"] = [$classId, $sectionId];
                }
            });

        if (empty($targets)) {
            $this->command?->line('Homework: no parent-linked students, skipping.');

            return;
        }

        // [titleSuffix, description, dueInDays]
        $items = [
            ['English — read and summarise', 'Read the chapter "The Kind Lion" and write a 5-line summary in your notebook.', 0],
            ['Maths worksheet — numbers 1–20', 'Complete the attached worksheet on counting and writing numbers 1 to 20.', 1],
            ['Drawing — my family', 'Draw and colour a picture of your family. Bring it to class this week.', 2],
        ];

        $count = 0;
        foreach (array_slice($targets, 0, 8) as [$classId, $sectionId]) {
            $subject = optional(SchoolClass::find($classId))->subjects->first();

            foreach ($items as [$suffix, $description, $dueInDays]) {
                Homework::create([
                    'school_id' => $schoolId,
                    'school_class_id' => $classId,
                    'section_id' => $sectionId,
                    'subject_id' => $subject?->id,
                    'staff_id' => $staff->id,
                    'title' => 'Demo: ' . $suffix,
                    'description' => $description,
                    'due_date' => Carbon::now()->addDays($dueInDays)->format('Y-m-d'),
                ]);
                $count++;
            }
        }

        $this->command?->line("Homework: seeded {$count} across " . min(count($targets), 8) . ' section(s).');
    }

    private function seedGallery(int $schoolId): void
    {
        $already = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('title', 'like', 'Demo:%')
            ->exists();
        if ($already) {
            $this->command?->line('Gallery: demo rows already present, skipping.');

            return;
        }

        $albums = [
            ['Demo: Independence Day celebration', 'Highlights from our Independence Day programme.', 2],
            ['Demo: Sports Day 2026', 'Track events, races and the prize distribution.', 5],
        ];

        foreach ($albums as [$title, $description, $daysAgo]) {
            $album = new GalleryAlbum([
                'title' => $title,
                'description' => $description,
                'is_published' => true,
                'sort_order' => 0,
            ]);
            $album->school_id = $schoolId;
            $album->created_at = Carbon::now()->subDays($daysAgo);
            $album->save();
        }

        $this->command?->line('Gallery: seeded ' . count($albums) . '.');
    }
}
