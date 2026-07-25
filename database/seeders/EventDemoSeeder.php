<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo events for the school calendar / dashboard "Upcoming Events" widget.
 *
 * Seeds a realistic spread of ~18 UPCOMING events (start_date >= today) per
 * school so the dashboard widgets, ticker, and calendar have something to show.
 * A mix of 'event' and 'holiday' types; some span multiple days.
 *
 * Idempotent: removes its own demo rows (matched by title, per school) before
 * re-inserting, so re-running never duplicates. school_id is set explicitly
 * because the console has no authenticated user (BelongsToSchool won't auto-set).
 *
 * Run (all schools):      php artisan db:seed --class=EventDemoSeeder
 * Target one school:      EVENT_DEMO_SCHOOL=1 php artisan db:seed --class=EventDemoSeeder
 */
class EventDemoSeeder extends Seeder
{
    /**
     * Each row: [title, offset days from today, duration in days, type, description].
     */
    private const EVENTS = [
        ['Annual Sports Day',                 3,  1, 'event',   'Track & field events for all houses on the main ground. Parents welcome.'],
        ['Parent–Teacher Meeting',            5,  1, 'event',   'Term progress discussion with class teachers. Slots by class.'],
        ['Teacher Development Workshop',       6,  1, 'event',   'In-house pedagogy & assessment workshop for all teaching staff.'],
        ['Science Exhibition',                 8,  2, 'event',   'Student projects and working models on display in the science block.'],
        ['Independence Day Celebration',       9,  1, 'event',   'Flag hoisting, cultural performances and prize distribution.'],
        ['Inter-School Debate Competition',   12,  1, 'event',   'Hosting the district round of the inter-school debate championship.'],
        ['Blood Donation Drive',              14,  1, 'event',   'Voluntary blood donation camp in association with the city hospital.'],
        ["Founder's Day",                     15,  1, 'event',   'Commemorating the founding of the school with a special assembly.'],
        ['Cultural Fest "Utsav"',             18,  3, 'event',   'Three days of music, dance, drama and food stalls across the campus.'],
        ['Mid-Term Examinations Begin',       21,  5, 'event',   'Mid-term written examinations for all classes as per the datesheet.'],
        ['Diwali Break',                      26,  4, 'holiday', 'School closed for the festival of lights. Reopens after the break.'],
        ['Book Week',                         28,  5, 'event',   'Reading challenges, author talks and a book fair in the library.'],
        ['Annual Art & Craft Fair',           32,  1, 'event',   'Exhibition and sale of student artwork, pottery and handicrafts.'],
        ['Winter Sports Meet',                36,  2, 'event',   'Inter-house winter sports including chess, carrom and badminton.'],
        ['Field Trip to Science Museum',      40,  1, 'event',   'Guided educational visit for classes VI–VIII. Consent forms required.'],
        ['Republic Day Function',             45,  1, 'event',   'Parade, patriotic songs and the annual NCC display.'],
        ['Health & Wellness Camp',            50,  1, 'event',   'Free health check-ups and a wellness seminar for students and staff.'],
        ['Annual Day & Prize Distribution',   58,  1, 'event',   'Grand annual function with performances and academic awards.'],
    ];

    public function run(): void
    {
        $only = env('EVENT_DEMO_SCHOOL');

        $schools = School::query()
            ->when($only, fn ($q) => $q->where('id', $only))
            ->get(['id', 'name']);

        if ($schools->isEmpty()) {
            $this->command?->error('EventDemoSeeder: no schools found'
                . ($only ? " for id #{$only}." : '.'));
            return;
        }

        $titles = array_column(self::EVENTS, 0);
        $today  = Carbon::today();
        $total  = 0;

        foreach ($schools as $school) {
            // Clean previous demo rows for this school so re-runs stay idempotent.
            Event::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereIn('title', $titles)
                ->delete();

            foreach (self::EVENTS as [$title, $offset, $duration, $type, $description]) {
                $start = $today->copy()->addDays($offset);

                Event::create([
                    'school_id'   => $school->id,
                    'title'       => $title,
                    'description' => $description,
                    'start_date'  => $start,
                    'end_date'    => $start->copy()->addDays(max(0, $duration - 1)),
                    'type'        => $type,
                ]);
                $total++;
            }
        }

        $this->command?->info("EventDemoSeeder: seeded {$total} events across {$schools->count()} school(s).");
    }
}
