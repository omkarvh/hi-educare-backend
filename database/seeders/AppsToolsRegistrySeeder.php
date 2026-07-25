<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Apps\Core\Models\AppsTool;
use Illuminate\Database\Seeder;

/**
 * AppsToolsRegistrySeeder — Seeds the initial Apps Center tools catalog.
 *
 * Run: php artisan db:seed --class=AppsToolsRegistrySeeder
 *
 * This seeder is ISOLATED and does not affect any other table.
 * It uses updateOrCreate keyed on 'key' so it is idempotent.
 */
class AppsToolsRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $tools = [
            // ── Academic ──────────────────────────────────────────────
            [
                'key'         => 'question_paper_generator',
                'name'        => 'Question Paper Generator',
                'description' => 'Generate offline exam papers with Excel import, multi-section support, and print-ready PDFs.',
                'category'    => 'academic',
                'icon'        => 'fas fa-file-alt',
                'route'       => 'school.apps.qpg.index',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'active',
                'is_new'      => true,
                'is_popular'  => false,
                'sort_order'  => 1,
            ],
            [
                'key'         => 'syllabus_tracker',
                'name'        => 'Syllabus Completion Tracker',
                'description' => 'Track chapter-wise syllabus completion per subject per class.',
                'category'    => 'academic',
                'icon'        => 'fas fa-tasks',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 10,
            ],
            [
                'key'         => 'lesson_plan_builder',
                'name'        => 'Lesson Plan Builder',
                'description' => 'Create structured digital lesson plans with objectives, methodology, and assessments.',
                'category'    => 'academic',
                'icon'        => 'fas fa-chalkboard-teacher',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 11,
            ],
            [
                'key'         => 'academic_calendar',
                'name'        => 'Academic Calendar Builder',
                'description' => 'Visual planner for the school year — holidays, exams, events, and PTM days.',
                'category'    => 'academic',
                'icon'        => 'fas fa-calendar-alt',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal', 'teacher', 'staff'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 12,
            ],

            // ── Insights ──────────────────────────────────────────────
            [
                'key'         => 'at_risk_detector',
                'name'        => 'At-Risk Student Detector',
                'description' => 'Flag students at academic risk using attendance and marks trends.',
                'category'    => 'insights',
                'icon'        => 'fas fa-exclamation-triangle',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal'],
                'status'      => 'coming_soon',
                'is_new'      => true,
                'is_popular'  => false,
                'sort_order'  => 2,
            ],
            [
                'key'         => 'student_360',
                'name'        => 'Student 360 View',
                'description' => 'Unified student profile — attendance, fees, marks, and notes in one page.',
                'category'    => 'insights',
                'icon'        => 'fas fa-user-circle',
                'route'       => 'school.apps.s360.index',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'active',
                'is_new'      => true,
                'is_popular'  => true,
                'sort_order'  => 3,
            ],
            [
                'key'         => 'class_health',
                'name'        => 'Class Health Dashboard',
                'description' => 'One-page overview: attendance, marks, fees, and at-risk count per class.',
                'category'    => 'insights',
                'icon'        => 'fas fa-heartbeat',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 13,
            ],
            [
                'key'         => 'fee_forecast',
                'name'        => 'Fee Collection Forecast',
                'description' => 'Forecast monthly fee collection based on historical payment patterns.',
                'category'    => 'insights',
                'icon'        => 'fas fa-chart-line',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 14,
            ],
            [
                'key'         => 'promotion_assistant',
                'name'        => 'Year-End Promotion Assistant',
                'description' => 'Automatic pass/fail/compartment recommendations based on configurable thresholds.',
                'category'    => 'insights',
                'icon'        => 'fas fa-level-up-alt',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 15,
            ],

            // ── Utility ───────────────────────────────────────────────
            [
                'key'         => 'seating_planner',
                'name'        => 'Seating Arrangement Generator',
                'description' => 'Auto-generate exam hall seating with class interleaving and hall tickets.',
                'category'    => 'utility',
                'icon'        => 'fas fa-th',
                'route'       => 'school.apps.seating.index',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'active',
                'is_new'      => true,
                'is_popular'  => false,
                'sort_order'  => 4,
            ],
            [
                'key'         => 'data_import_export',
                'name'        => 'Data Export Hub',
                'description' => 'Export any module\'s data with column-level selection, custom fields, filters, and Excel/CSV downloads.',
                'category'    => 'utility',
                'icon'        => 'fas fa-exchange-alt',
                'route'       => 'school.apps.export.index',
                'roles_json'  => ['school_admin'],
                'status'      => 'active',
                'is_new'      => true,
                'is_popular'  => false,
                'sort_order'  => 5,
            ],

            // ── Analytics ─────────────────────────────────────────────
            [
                'key'         => 'result_analysis',
                'name'        => 'Result Analysis Tool',
                'description' => 'Subject-wise averages, pass/fail counts, mark distribution, and rank lists.',
                'category'    => 'analytics',
                'icon'        => 'fas fa-poll',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal', 'teacher'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 6,
            ],
            [
                'key'         => 'attendance_trends',
                'name'        => 'Attendance Trend Analyzer',
                'description' => 'Month-by-month attendance trends per class or school-wide.',
                'category'    => 'analytics',
                'icon'        => 'fas fa-chart-area',
                'route'       => '#',
                'roles_json'  => ['school_admin', 'principal'],
                'status'      => 'coming_soon',
                'is_new'      => false,
                'is_popular'  => false,
                'sort_order'  => 16,
            ],
        ];

        foreach ($tools as $tool) {
            AppsTool::updateOrCreate(
                ['key' => $tool['key']],
                $tool
            );
        }
    }
}
