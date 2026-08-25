<?php

namespace App\Support\Notifications;

/**
 * Declares the {{variables}} each notification type exposes to its templates,
 * with a human label + sample value. Powers:
 *   - the template editor's "available variables" chips (Phase 3),
 *   - preview rendering with sample data,
 *   - validation that a template only references variables the event emits.
 *
 * The runtime values come from each Notification class's templateData(); this
 * registry is the static catalogue describing them. Keys here MUST match the
 * keys returned by the corresponding templateData().
 */
class TemplateVariables
{
    /**
     * type name => [ variable => ['label' => ..., 'sample' => ...], ... ]
     *
     * @var array<string, array<string, array{label: string, sample: string}>>
     */
    private const MAP = [
        'exam_result' => [
            'student_name' => ['label' => 'Student Name', 'sample' => 'Aarav Sharma'],
            'exam'         => ['label' => 'Exam Name',    'sample' => 'Term 1'],
            'roll_no'      => ['label' => 'Roll Number',  'sample' => '23'],
            'class'        => ['label' => 'Class',        'sample' => 'Grade 5'],
            'section'      => ['label' => 'Section',      'sample' => 'A'],
            'school_name'  => ['label' => 'School Name',  'sample' => 'Yug International'],
        ],
        'fee_submission' => [
            'student_name'  => ['label' => 'Student Name',   'sample' => 'Aarav Sharma'],
            'amount'        => ['label' => 'Amount',         'sample' => '5000'],
            'currency'      => ['label' => 'Currency Symbol','sample' => '$'],
            'receipt_no'    => ['label' => 'Receipt Number', 'sample' => 'RCPT-00123'],
            'payment_date'  => ['label' => 'Payment Date',   'sample' => '31 May, 2026'],
            'payment_mode'  => ['label' => 'Payment Mode',   'sample' => 'Online'],
            'class'         => ['label' => 'Class',          'sample' => 'Grade 5'],
            'section'       => ['label' => 'Section',        'sample' => 'A'],
            'school_name'   => ['label' => 'School Name',    'sample' => 'Yug International'],
        ],

        'fee_reminder_due' => [
            'student_name'      => ['label' => 'Student Name',      'sample' => 'Aarav Sharma'],
            'amount'            => ['label' => 'Amount',            'sample' => '5000'],
            'currency'          => ['label' => 'Currency Symbol',   'sample' => '$'],
            'school_name'       => ['label' => 'School Name',       'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name', 'sample' => 'YIS'],
        ],

        'student_attendance' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name' => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'status'            => ['label' => 'Status (PRESENT/LATE)', 'sample' => 'PRESENT'],
            'date'              => ['label' => 'Date',                 'sample' => '31 May, 2026'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'student_absent' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name' => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'date'              => ['label' => 'Date',                 'sample' => '31 May, 2026'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'student_birthday' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name' => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'class'             => ['label' => 'Class',                'sample' => 'Grade 5'],
            'section'           => ['label' => 'Section',              'sample' => 'A'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'staff_birthday' => [
            'staff_name'        => ['label' => 'Staff Name (First)',  'sample' => 'Priya'],
            'staff_full_name'   => ['label' => 'Staff Full Name',     'sample' => 'Priya Verma'],
            'department'        => ['label' => 'Department',          'sample' => 'Mathematics'],
            'designation'       => ['label' => 'Designation',         'sample' => 'Senior Teacher'],
            'school_name'       => ['label' => 'School Name',         'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',   'sample' => 'YIS'],
        ],

        'student_punch_out' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'time'              => ['label' => 'Punch-out Time',       'sample' => '03:30 PM'],
            'date'              => ['label' => 'Date',                 'sample' => '31 May, 2026'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'homework_assigned' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'subject'           => ['label' => 'Subject',             'sample' => 'Mathematics'],
            'class'             => ['label' => 'Class',               'sample' => 'Grade 5'],
            'section'           => ['label' => 'Section',             'sample' => 'A'],
            'due_date'          => ['label' => 'Due Date',            'sample' => '02 Jun, 2026'],
            'topic'             => ['label' => 'Topic / Title',       'sample' => 'Algebra Worksheet'],
            'school_name'       => ['label' => 'School Name',         'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',   'sample' => 'YIS'],
        ],

        'ptm_scheduled' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name' => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'meeting_title'     => ['label' => 'Meeting Title',        'sample' => 'Term 1 PTM'],
            'meeting_date'      => ['label' => 'Meeting Date',         'sample' => '12 Jun, 2026'],
            'meeting_time'      => ['label' => 'Meeting Time',         'sample' => '10:00 AM'],
            'venue'             => ['label' => 'Venue / Link',         'sample' => 'School Auditorium'],
            'mode'              => ['label' => 'Mode',                 'sample' => 'In person'],
            'class_name'        => ['label' => 'Class',               'sample' => 'Grade 5'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'lesson_plan_reminder' => [
            'teacher_name'      => ['label' => 'Teacher Name',       'sample' => 'Priya Verma'],
            'week_range'        => ['label' => 'Week Range',         'sample' => '09 Jun – 15 Jun'],
            'pending_count'     => ['label' => 'Pending Plan Count', 'sample' => '3'],
            'deadline_day'      => ['label' => 'Deadline Day',       'sample' => 'Sunday'],
            'deadline_time'     => ['label' => 'Deadline Time',      'sample' => '22:00'],
            'portal_link'       => ['label' => 'Planner Link',       'sample' => 'https://school.example.com/school/lesson-plans/plans'],
            'school_name'       => ['label' => 'School Name',        'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',  'sample' => 'YIS'],
        ],

        'behaviour_incident' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name' => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'incident_title'    => ['label' => 'Incident Title',       'sample' => 'Late Submission'],
            'incident_type'     => ['label' => 'Incident Type',        'sample' => 'Negative'],
            'incident_date'     => ['label' => 'Incident Date',        'sample' => '31 May, 2026'],
            'description'       => ['label' => 'Description',           'sample' => 'Homework submitted late.'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',     'sample' => 'YIS'],
        ],

        'online_admission_submit' => [
            'parent_name'       => ['label' => 'Parent Name',       'sample' => 'Rajesh Sharma'],
            'student_name'      => ['label' => 'Student Name',      'sample' => 'Aarav Sharma'],
            'ref_no'            => ['label' => 'Reference Number',  'sample' => '1024'],
            'date'              => ['label' => 'Date',              'sample' => '31 May, 2026'],
            'school_name'       => ['label' => 'School Name',       'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name', 'sample' => 'YIS'],
        ],

        'lead_application_request' => [
            'student_name'      => ['label' => 'Student Name',       'sample' => 'Aarav Sharma'],
            'application_no'    => ['label' => 'Application Number', 'sample' => 'APP-4F2A19'],
            'link'              => ['label' => 'Application Link',   'sample' => 'https://school.example.com/apply/yis/complete'],
            'school_name'       => ['label' => 'School Name',        'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',  'sample' => 'YIS'],
        ],

        'live_class_start' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'subject'           => ['label' => 'Subject',              'sample' => 'Mathematics'],
            'topic'             => ['label' => 'Topic / Title',        'sample' => 'Algebra Live Session'],
            'time'              => ['label' => 'Start Time',           'sample' => '04:00 PM'],
            'meeting_link'      => ['label' => 'Join Link',            'sample' => 'https://meet.example.com/abc'],
            'class'             => ['label' => 'Class',                'sample' => 'Grade 5'],
            'section'           => ['label' => 'Section',              'sample' => 'A'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'online_exam_publish' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'exam_title'        => ['label' => 'Exam Title',           'sample' => 'Unit Test 1'],
            'subject'           => ['label' => 'Subject',              'sample' => 'Mathematics'],
            'class'             => ['label' => 'Class',                'sample' => 'Grade 5'],
            'section'           => ['label' => 'Section',              'sample' => 'A'],
            'start_time'        => ['label' => 'Start Time',           'sample' => '02 Jun, 2026 10:00 AM'],
            'duration'          => ['label' => 'Duration (mins)',      'sample' => '30'],
            'total_marks'       => ['label' => 'Total Marks',          'sample' => '50'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'library_book_issue' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'book_title'        => ['label' => 'Book Title',           'sample' => 'The Jungle Book'],
            'issue_date'        => ['label' => 'Issue Date',           'sample' => '31 May, 2026'],
            'due_date'          => ['label' => 'Return By (Due Date)', 'sample' => '14 Jun, 2026'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'transport_fees' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'route_name'        => ['label' => 'Route Name',           'sample' => 'Route 4 — North'],
            'stop_name'         => ['label' => 'Stop Name',            'sample' => 'Green Park'],
            'amount'            => ['label' => 'Monthly Fee',          'sample' => '1,200.00'],
            'currency'          => ['label' => 'Currency Symbol',      'sample' => '$'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'bus_proximity_alert' => [
            'student_name'      => ['label' => 'Student Full Name', 'sample' => 'Aarav Sharma'],
            'vehicle_number'    => ['label' => 'Vehicle Number',    'sample' => 'RJ14-AB-1234'],
            'stop_name'         => ['label' => 'Stop Name',         'sample' => 'Green Park'],
            'distance'          => ['label' => 'Distance (km)',     'sample' => '0.8'],
            'school_name'       => ['label' => 'School Name',       'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name', 'sample' => 'YIS'],
        ],

        // Shared by LoginCredentialNotification (student/parent admission) and
        // StaffLoginCredentialNotification — both map to the same type, so only
        // variables BOTH flows can supply are declared here.
        'login_credential' => [
            'recipient_name'    => ['label' => 'Recipient Name',                  'sample' => 'Rajesh Sharma'],
            'credentials'       => ['label' => 'Credentials (username/password)', 'sample' => "User: parent@example.com\nPass: Abc@1234"],
            'login_url'         => ['label' => 'Login Link',                      'sample' => 'https://school.example.com/login'],
            'school_name'       => ['label' => 'School Name',                     'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',               'sample' => 'YIS'],
        ],

        'assessment_result_published' => [
            'student_name'      => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'assessment_title'  => ['label' => 'Assessment Title',     'sample' => 'Weekly Test 3'],
            'assessment_type'   => ['label' => 'Assessment Type',      'sample' => 'Weekly Test'],
            'subject'           => ['label' => 'Subject',              'sample' => 'Mathematics'],
            'class'             => ['label' => 'Class',                'sample' => 'Grade 5'],
            'section'           => ['label' => 'Section',              'sample' => 'A'],
            'date'              => ['label' => 'Assessment Date',      'sample' => '31 May, 2026'],
            'result_text'       => ['label' => 'Result (e.g. 15/20)',  'sample' => '15/20'],
            'marks_obtained'    => ['label' => 'Marks Obtained',       'sample' => '15'],
            'total_marks'       => ['label' => 'Total Marks',          'sample' => '20'],
            'percentage'        => ['label' => 'Percentage',           'sample' => '75%'],
            'school_name'       => ['label' => 'School Name',          'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',    'sample' => 'YIS'],
        ],

        'due_slip_generated' => [
            'student_name'        => ['label' => 'Student Name (First)', 'sample' => 'Aarav'],
            'student_full_name'   => ['label' => 'Student Full Name',    'sample' => 'Aarav Sharma'],
            'admission_no'        => ['label' => 'Admission No',         'sample' => 'YISADM-01'],
            'slip_code'           => ['label' => 'Slip Code',            'sample' => 'DS-2026-001'],
            'month'               => ['label' => 'Month',                'sample' => 'May 2026'],
            'currency'            => ['label' => 'Currency Symbol',      'sample' => '$'],
            'previous_due'        => ['label' => 'Previous Due',         'sample' => '1,200.00'],
            'current_month_total' => ['label' => 'Current Month Total',  'sample' => '3,000.00'],
            'total_due'           => ['label' => 'Total Due',            'sample' => '4,200.00'],
            'school_name'         => ['label' => 'School Name',          'sample' => 'Yug International'],
        ],

        // Gate Pass. These lists must stay in step with templateData() on
        // GatePassIssuedNotification / GatePassMovementNotification — a variable
        // offered here but not supplied there renders blank in a live message.
        'gate_pass_issued' => [
            'student_name'      => ['label' => 'Student Full Name',   'sample' => 'Aarav Sharma'],
            'class_name'        => ['label' => 'Class & Section',     'sample' => 'Class IV A'],
            'pass_no'           => ['label' => 'Pass Number',         'sample' => 'GP/YIS/2026/00042'],
            'reason'            => ['label' => 'Reason',              'sample' => 'Sick / unwell'],
            'exit_time'         => ['label' => 'Expected Exit Time',  'sample' => '11:30 AM'],
            'escort_name'       => ['label' => 'Collected By',        'sample' => 'Rakesh Verma'],
            'escort_relation'   => ['label' => 'Relation to Student', 'sample' => 'Uncle'],
            'school_name'       => ['label' => 'School Name',         'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',   'sample' => 'YIS'],
        ],
        'gate_pass_exit' => [
            'student_name'      => ['label' => 'Student Full Name',   'sample' => 'Aarav Sharma'],
            'class_name'        => ['label' => 'Class & Section',     'sample' => 'Class IV A'],
            'pass_no'           => ['label' => 'Pass Number',         'sample' => 'GP/YIS/2026/00042'],
            'reason'            => ['label' => 'Reason',              'sample' => 'Sick / unwell'],
            'direction'         => ['label' => 'Direction (out/in)',  'sample' => 'out'],
            'time'              => ['label' => 'Time',                'sample' => '11:42 AM'],
            'escort_name'       => ['label' => 'Collected By',        'sample' => 'Rakesh Verma'],
            'escort_relation'   => ['label' => 'Relation to Student', 'sample' => 'Uncle'],
            'gate_name'         => ['label' => 'Gate',                'sample' => 'Main Gate'],
            'school_name'       => ['label' => 'School Name',         'sample' => 'Yug International'],
            'school_short_name' => ['label' => 'School Short Name',   'sample' => 'YIS'],
        ],
    ];

    /**
     * Variable definitions for a type (empty array if not registered yet).
     *
     * @return array<string, array{label: string, sample: string}>
     */
    public static function for(string $typeName): array
    {
        return self::MAP[$typeName] ?? [];
    }

    /**
     * Sample data keyed by variable name — used for editor previews.
     *
     * @return array<string, string>
     */
    public static function sampleData(string $typeName): array
    {
        return array_map(fn ($v) => $v['sample'], self::for($typeName));
    }

    /**
     * Allowed variable names for a type.
     *
     * @return list<string>
     */
    public static function names(string $typeName): array
    {
        return array_keys(self::for($typeName));
    }

    public static function isRegistered(string $typeName): bool
    {
        return isset(self::MAP[$typeName]);
    }

    /**
     * All notification type names that currently support editable templates
     * (i.e. their notification class is wired + variables declared here).
     *
     * @return list<string>
     */
    public static function registeredTypes(): array
    {
        return array_keys(self::MAP);
    }
}
