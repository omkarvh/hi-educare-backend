<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FestivalCalendarEntry;
use Illuminate\Database\Seeder;

/**
 * Platform-seeded master festival calendar (school_id = null): the festivals a
 * school can switch on for auto-greetings. Fixed-date observances carry an
 * exact `date` (matched by month+day every year); movable/astronomical
 * festivals carry an explicit `observed_dates` list — deliberately seeded, NEVER
 * computed in code, because a wrong Diwali date is worse than no feature. Dates
 * are best-effort and schools verify/edit them (a "review upcoming festivals"
 * nudge surfaces them 7 days ahead).
 *
 * Idempotent: keyed by (school_id=null, slug) via updateOrCreate.
 */
class FestivalCalendarSeeder extends Seeder
{
    public function run(): void
    {
        // Fixed national days & observances (matched by month+day, any year).
        $fixed = [
            ['New Year',          'new-year',          '01-01', 'ALL'],
            ['Makar Sankranti',   'makar-sankranti',   '01-14', 'ALL'],
            ['Republic Day',      'republic-day',      '01-26', 'ALL'],
            ['Baisakhi',          'baisakhi',          '04-13', 'PB'],
            ['Labour Day',        'labour-day',        '05-01', 'ALL'],
            ['Independence Day',  'independence-day',  '08-15', 'ALL'],
            ['Teachers\' Day',    'teachers-day',      '09-05', 'ALL'],
            ['Gandhi Jayanti',    'gandhi-jayanti',    '10-02', 'ALL'],
            ['Children\'s Day',   'childrens-day',     '11-14', 'ALL'],
            ['Christmas',         'christmas',         '12-25', 'ALL'],
        ];

        foreach ($fixed as [$name, $slug, $md, $region]) {
            FestivalCalendarEntry::updateOrCreate(
                ['school_id' => null, 'slug' => $slug],
                [
                    'name'     => $name,
                    // Store a representative date; the command matches by month+day.
                    'date'     => '2025-' . $md,
                    'region'   => $region,
                    'is_active'=> true,
                ]
            );
        }

        // Movable / astronomical festivals — explicit per-year date lists
        // (best-effort; schools verify). lunar_rule is a human note only.
        $movable = [
            ['Pongal',              'pongal',              'TN',  'Tamil harvest festival', ['2026-01-14', '2027-01-15', '2028-01-15']],
            ['Maha Shivratri',      'maha-shivratri',      'ALL', 'Phalguna Krishna Chaturdashi', ['2026-02-15', '2027-03-06', '2028-02-23']],
            ['Holi',                'holi',                'ALL', 'Phalguna Purnima (next day)', ['2026-03-04', '2027-03-22', '2028-03-11']],
            ['Ram Navami',          'ram-navami',          'ALL', 'Chaitra Shukla Navami', ['2026-03-26', '2027-04-15', '2028-04-03']],
            ['Eid al-Fitr',         'eid-al-fitr',         'ALL', 'Shawwal 1 (moon-sighting)', ['2026-03-20', '2027-03-10', '2028-02-27']],
            ['Baisakhi (Vaisakhi)', 'vaisakhi',            'PB',  'Solar new year', ['2026-04-14', '2027-04-14', '2028-04-13']],
            ['Buddha Purnima',      'buddha-purnima',      'ALL', 'Vaishakha Purnima', ['2026-05-01', '2027-05-20', '2028-05-09']],
            ['Eid al-Adha',         'eid-al-adha',         'ALL', 'Dhu al-Hijjah 10 (moon-sighting)', ['2026-05-27', '2027-05-17', '2028-05-05']],
            ['Raksha Bandhan',      'raksha-bandhan',      'ALL', 'Shravana Purnima', ['2026-08-28', '2027-08-17', '2028-09-04']],
            ['Janmashtami',         'janmashtami',         'ALL', 'Bhadrapada Krishna Ashtami', ['2026-09-04', '2027-08-25', '2028-09-12']],
            ['Ganesh Chaturthi',    'ganesh-chaturthi',    'ALL', 'Bhadrapada Shukla Chaturthi', ['2026-09-14', '2027-09-04', '2028-08-23']],
            ['Onam',                'onam',                'KL',  'Thiruvonam (Chingam)', ['2026-08-26', '2027-09-14', '2028-09-02']],
            ['Navratri (start)',    'navratri',            'ALL', 'Ashwin Shukla Pratipada', ['2026-10-11', '2027-09-30', '2028-10-18']],
            ['Dussehra',            'dussehra',            'ALL', 'Ashwin Shukla Dashami', ['2026-10-20', '2027-10-09', '2028-10-27']],
            ['Karva Chauth',        'karva-chauth',        'ALL', 'Kartik Krishna Chaturthi', ['2026-10-29', '2027-10-18', '2028-11-05']],
            ['Diwali',              'diwali',              'ALL', 'Kartik Amavasya', ['2026-11-08', '2027-10-29', '2028-11-17']],
            ['Guru Nanak Jayanti',  'guru-nanak-jayanti',  'ALL', 'Kartik Purnima', ['2026-11-24', '2027-11-14', '2028-11-02']],
        ];

        foreach ($movable as [$name, $slug, $region, $rule, $dates]) {
            FestivalCalendarEntry::updateOrCreate(
                ['school_id' => null, 'slug' => $slug],
                [
                    'name'           => $name,
                    'region'         => $region,
                    'lunar_rule'     => $rule,
                    'observed_dates' => $dates,
                    'is_active'      => true,
                ]
            );
        }

        $this->command?->info('Seeded ' . (count($fixed) + count($movable)) . ' master festival calendar entries.');
    }
}
