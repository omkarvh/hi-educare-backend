<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MarksheetPresetSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('marksheet_presets')->truncate();
        $presets = [
            // ─────────────────────────────────────────────────────────────────
            // 1. CLASSIC — Simple single or multi-exam: Subject | Marks | Max | Grade
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Classic',
                'description' => 'Simple format: Subject, Marks Obtained, Max Marks, Grade. Works for any number of exams.',
                'column_config' => json_encode([
                    ['type' => 'subject_name',  'label' => 'Subject',         'width' => '30%', 'visible' => true, 'locked' => true],
                    ['type' => 'exam_total',     'label' => 'Marks Obtained',  'width' => '20%', 'visible' => true, 'exam_index' => 'all'],
                    ['type' => 'full_marks',     'label' => 'Max Marks',       'width' => '15%', 'visible' => true],
                    ['type' => 'percentage',     'label' => '%',               'width' => '15%', 'visible' => true],
                    ['type' => 'grade',          'label' => 'Grade',           'width' => '10%', 'visible' => true],
                    ['type' => 'rank',           'label' => 'Rank',            'width' => '10%', 'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#1a5c1a',
                    'header_color' => '#ffffff',
                    'border_color' => '#999999',
                    'font_size'    => '12px',
                    'row_alt_bg'   => '#f9f9f9',
                ]),
                'section_config' => json_encode([
                    'show_school_header'  => true,
                    'show_student_info'   => true,
                    'show_attendance'     => true,
                    'show_cocurricular'   => true,
                    'show_grading_scale'  => true,
                    'show_signatures'     => true,
                    'show_photo'          => true,
                ]),
                'is_system' => true,
            ],

            // ─────────────────────────────────────────────────────────────────
            // 2. MULTI-TERM WEIGHTED — Full consolidated: each exam's components
            //    + per-exam total/grade + weighted grand total + % + grade + rank
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Multi-Term Weighted',
                'description' => 'Full consolidated: per-exam components, totals, weighted grand total, percentage, grade, rank. Best for 2-3 term annual reports.',
                'column_config' => json_encode([
                    ['type' => 'subject_name',      'label' => 'Subject',   'width' => '18%', 'visible' => true, 'locked' => true],
                    ['type' => 'exam_components',   'label' => 'auto',      'width' => 'auto', 'visible' => true, 'exam_index' => 0, 'show_subtotal' => true, 'show_grade' => true],
                    ['type' => 'exam_components',   'label' => 'auto',      'width' => 'auto', 'visible' => true, 'exam_index' => 1, 'show_subtotal' => true, 'show_grade' => true],
                    ['type' => 'grand_total',       'label' => 'Grand Total', 'width' => '8%', 'visible' => true],
                    ['type' => 'percentage',        'label' => '%',           'width' => '7%', 'visible' => true],
                    ['type' => 'grade',             'label' => 'Grade',       'width' => '7%', 'visible' => true],
                    ['type' => 'rank',              'label' => 'Rank',        'width' => '5%', 'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#1a3c6e',
                    'header_color' => '#ffffff',
                    'border_color' => '#666666',
                    'font_size'    => '11px',
                    'row_alt_bg'   => '#f0f4ff',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_cocurricular'  => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => true,
                ]),
                'is_system' => true,
            ],

            // ─────────────────────────────────────────────────────────────────
            // 3. CBSE CCE STYLE — PT(10) | SEA(5) | Half-Yearly(80) | Total(100) | Grade
            //    Matches CBSE Continuous & Comprehensive Evaluation pattern
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'CBSE Style',
                'description' => 'CBSE CCE format: PT(10), SEA(5), Half-Yearly(80), Max(100), Total, Grade. Also works for ICSE/State board variants.',
                'column_config' => json_encode([
                    ['type' => 'subject_name',    'label' => 'Subject',         'width' => '22%', 'visible' => true, 'locked' => true],
                    ['type' => 'exam_component',  'label' => 'PT (10)',         'width' => '8%',  'visible' => true, 'exam_index' => 0, 'component_name' => 'PT'],
                    ['type' => 'exam_component',  'label' => 'PF (5)',          'width' => '8%',  'visible' => true, 'exam_index' => 0, 'component_name' => 'PF'],
                    ['type' => 'exam_component',  'label' => 'SEA (5)',         'width' => '8%',  'visible' => true, 'exam_index' => 0, 'component_name' => 'SEA'],
                    ['type' => 'exam_component',  'label' => 'Mid Term (80)',   'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'MidTerm'],
                    ['type' => 'full_marks',      'label' => 'Max (100)',       'width' => '8%',  'visible' => true],
                    ['type' => 'exam_total',      'label' => 'Total',           'width' => '8%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'grade',           'label' => 'Grade',           'width' => '8%',  'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#2c3e50',
                    'header_color' => '#ffffff',
                    'border_color' => '#333333',
                    'font_size'    => '11px',
                    'row_alt_bg'   => '#fafafa',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_cocurricular'  => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => false,
                ]),
                'is_system' => true,
            ],

            // ─────────────────────────────────────────────────────────────────
            // 4. SEMESTER — Theory | Internal/Practical | Highest | Obtained | Total | Grade
            //    Matches the WBBSE/semester-style format seen in the sample images
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Semester (Theory + Practical)',
                'description' => 'Semester format with Full Marks, Highest Marks, and Marks Obtained split by Theory/Internal+Practical. Matches WBBSE and similar boards.',
                'column_config' => json_encode([
                    ['type' => 'subject_name',    'label' => 'Subjects',                      'width' => '20%', 'visible' => true, 'locked' => true],
                    ['type' => 'full_marks',      'label' => 'Full Marks · Theory',            'width' => '7%',  'visible' => true, 'component_name' => 'Theory'],
                    ['type' => 'full_marks',      'label' => 'Full Marks · Int./Prac.',        'width' => '7%',  'visible' => true, 'component_name' => 'Internal'],
                    ['type' => 'highest_marks',   'label' => 'Highest · Theory',               'width' => '7%',  'visible' => true, 'component_name' => 'Theory'],
                    ['type' => 'highest_marks',   'label' => 'Highest · Int./Prac.',           'width' => '7%',  'visible' => true, 'component_name' => 'Internal'],
                    ['type' => 'exam_component',  'label' => 'Obtained · Theory',              'width' => '7%',  'visible' => true, 'exam_index' => 0, 'component_name' => 'Theory'],
                    ['type' => 'exam_component',  'label' => 'Obtained · Int./Prac.',          'width' => '7%',  'visible' => true, 'exam_index' => 0, 'component_name' => 'Internal'],
                    ['type' => 'exam_total',      'label' => 'Total',                          'width' => '8%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'grade',           'label' => 'Grade',                          'width' => '8%',  'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#5c3a1e',
                    'header_color' => '#ffffff',
                    'border_color' => '#888888',
                    'font_size'    => '11px',
                    'row_alt_bg'   => '#fffdf5',
                ]),
                'section_config' => json_encode([
                    'show_school_header'  => true,
                    'show_student_info'   => true,
                    'show_health_status'  => true,
                    'show_attendance'     => true,
                    'show_cocurricular'   => true,
                    'show_grading_scale'  => true,
                    'show_signatures'     => true,
                    'show_photo'          => true,
                ]),
                'is_system' => true,
            ],
            // ─────────────────────────────────────────────────────────────────
            // 5. CUMULATIVE PROGRESS REPORT — Board Style (WRI | VIVA | T | FM | HM)
            //    Full year consolidation with multiple unit tests and term exams
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Cumulative Progress Report',
                'description' => 'Comprehensive board-style report: FM, MO, HM for each exam. Sums all marks across Unit Tests and Terms. Ideal for full academic year progress tracking.',
                'column_config' => json_encode([
                    ['type' => 'subject_name',      'label' => 'Subject',          'width' => '15%', 'visible' => true, 'locked' => true],
                    // Exam 1
                    ['type' => 'full_marks',       'label' => 'FM',               'width' => '5%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'exam_total',        'label' => 'MO',               'width' => '5%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'highest_marks',     'label' => 'HM',               'width' => '5%',  'visible' => true, 'exam_index' => 0],
                    // Exam 2
                    ['type' => 'full_marks',       'label' => 'FM',               'width' => '5%',  'visible' => true, 'exam_index' => 1],
                    ['type' => 'exam_total',        'label' => 'MO',               'width' => '5%',  'visible' => true, 'exam_index' => 1],
                    ['type' => 'highest_marks',     'label' => 'HM',               'width' => '5%',  'visible' => true, 'exam_index' => 1],
                    // Exam 3
                    ['type' => 'full_marks',       'label' => 'FM',               'width' => '5%',  'visible' => true, 'exam_index' => 2],
                    ['type' => 'exam_total',        'label' => 'MO',               'width' => '5%',  'visible' => true, 'exam_index' => 2],
                    ['type' => 'highest_marks',     'label' => 'HM',               'width' => '5%',  'visible' => true, 'exam_index' => 2],
                    // Totals
                    ['type' => 'total_full_marks',  'label' => 'Total Marks',      'width' => '8%',  'visible' => true],
                    ['type' => 'total_marks',       'label' => 'Obtained Marks',   'width' => '8%',  'visible' => true],
                    ['type' => 'percentage',        'label' => 'Total %',          'width' => '7%',  'visible' => true],
                    ['type' => 'grade',             'label' => 'Grade',            'width' => '7%',  'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#2d3436',
                    'header_color' => '#ffffff',
                    'border_color' => '#636e72',
                    'font_size'    => '10px',
                    'row_alt_bg'   => '#f1f2f6',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_cocurricular'  => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => true,
                    'show_qr_code'       => true,
                ]),
                'is_system' => true,
            ],

            // ─────────────────────────────────────────────────────────────────
            // 6. WB BOARD STYLE (LANDSCAPE) — WRI | VIVA | T | HM
            //    Matches the large landscape board-style report card
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'WB Board Style (Landscape)',
                'description' => 'Professional Board style in Landscape. Features WRI/VIVA components, cumulative totals, and abbreviations legend.',
                'orientation' => 'landscape',
                'column_config' => json_encode([
                    ['type' => 'subject_name',       'label' => 'Subject',          'width' => '15%', 'visible' => true, 'locked' => true],
                    // Exam 1: 1st Unit Test
                    ['type' => 'full_marks',        'label' => 'FM',               'width' => '4%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'exam_total',         'label' => 'MO',               'width' => '4%',  'visible' => true, 'exam_index' => 0],
                    ['type' => 'highest_marks',      'label' => 'HM',               'width' => '4%',  'visible' => true, 'exam_index' => 0],
                    // Exam 2: Half Yearly
                    ['type' => 'full_marks',        'label' => 'FM',               'width' => '4%',  'visible' => true, 'exam_index' => 1],
                    ['type' => 'exam_component',     'label' => 'WRI',              'width' => '4%',  'visible' => true, 'exam_index' => 1, 'component_name' => 'Written'],
                    ['type' => 'exam_component',     'label' => 'VIVA',             'width' => '4%',  'visible' => true, 'exam_index' => 1, 'component_name' => 'Viva'],
                    ['type' => 'exam_total',         'label' => 'T',                'width' => '4%',  'visible' => true, 'exam_index' => 1],
                    ['type' => 'highest_marks',      'label' => 'HM',               'width' => '4%',  'visible' => true, 'exam_index' => 1],
                    // Exam 3: 2nd Unit Test
                    ['type' => 'full_marks',        'label' => 'FM',               'width' => '4%',  'visible' => true, 'exam_index' => 2],
                    ['type' => 'exam_total',         'label' => 'MO',               'width' => '4%',  'visible' => true, 'exam_index' => 2],
                    ['type' => 'highest_marks',      'label' => 'HM',               'width' => '4%',  'visible' => true, 'exam_index' => 2],
                    // Exam 4: Annual
                    ['type' => 'full_marks',        'label' => 'FM',               'width' => '4%',  'visible' => true, 'exam_index' => 3],
                    ['type' => 'exam_total',         'label' => 'MO',               'width' => '4%',  'visible' => true, 'exam_index' => 3],
                    ['type' => 'highest_marks',      'label' => 'HM',               'width' => '4%',  'visible' => true, 'exam_index' => 3],
                    // Grand Totals
                    ['type' => 'total_full_marks',   'label' => 'Full Marks',       'width' => '6%',  'visible' => true],
                    ['type' => 'total_marks',        'label' => 'Total Marks',      'width' => '6%',  'visible' => true],
                    ['type' => 'percentage',         'label' => 'Total %',          'width' => '5%',  'visible' => true],
                    ['type' => 'grade',              'label' => 'Grade',            'width' => '4%',  'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#f8f9fa',
                    'header_color' => '#000000',
                    'border_color' => '#000000',
                    'font_size'    => '9px',
                    'row_alt_bg'   => '#ffffff',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => true,
                    'show_qr_code'       => true,
                    'custom_components'  => ['abbreviations'],
                ]),
                'is_system' => true,
            ],

            // ─────────────────────────────────────────────────────────────────
            // 7. SEMESTER EVALUATION (PORTRAIT) — Health + Qualities
            //    Matches the portrait semester layout with non-academic sections
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Semester Evaluation (Pro)',
                'description' => 'Professional Portrait Semester layout. Includes Theory/Practical breakdown, Health Status, and Personal Qualities.',
                'orientation' => 'portrait',
                'column_config' => json_encode([
                    ['type' => 'subject_name',    'label' => 'SUBJECTS',                      'width' => '25%', 'visible' => true, 'locked' => true],
                    ['type' => 'full_marks',      'label' => 'FULL MARKS · THEORY',            'width' => '10%', 'visible' => true, 'component_name' => 'Theory'],
                    ['type' => 'full_marks',      'label' => 'FULL MARKS · INT./PRAC.',        'width' => '10%', 'visible' => true, 'component_name' => 'Internal'],
                    ['type' => 'highest_marks',   'label' => 'HIGHEST · THEORY',               'width' => '10%', 'visible' => true, 'component_name' => 'Theory'],
                    ['type' => 'highest_marks',   'label' => 'HIGHEST · INT./PRAC.',           'width' => '10%', 'visible' => true, 'component_name' => 'Internal'],
                    ['type' => 'exam_component',  'label' => 'OBTAINED · THEORY',              'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'Theory'],
                    ['type' => 'exam_component',  'label' => 'OBTAINED · INT./PRAC.',          'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'Internal'],
                    ['type' => 'exam_total',      'label' => 'TOTAL',                          'width' => '10%', 'visible' => true, 'exam_index' => 0],
                    ['type' => 'grade',           'label' => 'GRADE',                          'width' => '5%',  'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#ffffff',
                    'header_color' => '#000000',
                    'border_color' => '#000000',
                    'font_size'    => '10px',
                    'row_alt_bg'   => '#ffffff',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => true,
                    'show_qr_code'       => true,
                    'custom_components'  => ['health_status', 'personal_qualities'],
                ]),
                'is_system' => true,
            ],
            // ─────────────────────────────────────────────────────────────────
            // 8. SCHOLASTIC HIGHLIGHTS — PT(10) | PF(5) | SEA(5) | MidTerm(80) | G
            //    Clean, high-density format for modern report cards
            // ─────────────────────────────────────────────────────────────────
            [
                'name'        => 'Scholastic Highlights',
                'description' => 'Modern scholastic format: PT, PF, SEA, Mid-Term, Total, and Grade. Ideal for high-density academic reports.',
                'orientation' => 'portrait',
                'column_config' => json_encode([
                    ['type' => 'subject_name',    'label' => 'Subject',          'width' => '25%', 'visible' => true, 'locked' => true],
                    ['type' => 'exam_component',  'label' => 'PT (10)',          'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'PT'],
                    ['type' => 'exam_component',  'label' => 'PF (5)',           'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'PF'],
                    ['type' => 'exam_component',  'label' => 'SEA (5)',          'width' => '10%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'SEA'],
                    ['type' => 'exam_component',  'label' => 'Mid Term (80)',    'width' => '15%', 'visible' => true, 'exam_index' => 0, 'component_name' => 'MidTerm'],
                    ['type' => 'full_marks',      'label' => 'Max',              'width' => '10%', 'visible' => true],
                    ['type' => 'exam_total',      'label' => 'Total',            'width' => '10%', 'visible' => true, 'exam_index' => 0],
                    ['type' => 'grade',           'label' => 'G',                'width' => '10%', 'visible' => true],
                ]),
                'style_config' => json_encode([
                    'header_bg'    => '#ecf0f1',
                    'header_color' => '#2c3e50',
                    'border_color' => '#bdc3c7',
                    'font_size'    => '11px',
                    'row_alt_bg'   => '#fdfdfd',
                ]),
                'section_config' => json_encode([
                    'show_school_header' => true,
                    'show_student_info'  => true,
                    'show_attendance'    => true,
                    'show_cocurricular'  => true,
                    'show_grading_scale' => true,
                    'show_signatures'    => true,
                    'show_photo'         => true,
                    'show_qr_code'       => true,
                ]),
                'is_system' => true,
            ],
        ];

        foreach ($presets as $preset) {
            DB::table('marksheet_presets')->updateOrInsert(
                ['name' => $preset['name'], 'is_system' => true, 'school_id' => null],
                array_merge($preset, [
                    'school_id'  => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
