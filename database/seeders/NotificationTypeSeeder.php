<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use Illuminate\Database\Seeder;

class NotificationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'exam_result', 'description' => 'Sent when exam results are published.'],
            ['name' => 'behaviour_incident', 'description' => 'Sent when a behaviour incident is assigned.'],
            ['name' => 'student_leave_apply', 'description' => 'Sent to staff/guardian when leave is applied.'],
            ['name' => 'online_admission_submit', 'description' => 'Sent when online admission form is submitted.'],
            ['name' => 'fee_submission', 'description' => 'Sent when fees are successfully paid.'],
            ['name' => 'fee_reminder_due', 'description' => 'Sent via Cron Job for pending fees.'], // The monthly reminder
            ['name' => 'student_absent', 'description' => 'Sent when a student is marked absent.'],
            ['name' => 'homework_assigned', 'description' => 'Sent when new homework is created.'],
            ['name' => 'login_credential', 'description' => 'Sent when login details are generated.'],
            ['name' => 'online_exam_publish', 'description' => 'Sent when an online exam is published.'],
            ['name' => 'live_class_start', 'description' => 'Sent when a Zoom/GMeet class starts.'],
            ['name' => 'library_book_issue', 'description' => 'Sent when a book is issued.'],
            ['name' => 'transport_fees', 'description' => 'Sent for transport fee updates.'],
            ['name' => 'bus_proximity_alert', 'description' => 'Alert parents when the school bus is approaching their child\'s stop.'],
            ['name' => 'due_slip_generated', 'description' => 'Notify parents when monthly due slips are generated.'],
            ['name' => 'ptm_scheduled', 'description' => 'Sent to guardians when a Parent–Teacher Meeting is scheduled.'],
            ['name' => 'lesson_plan_reminder', 'description' => 'Weekly reminder to teachers to submit lesson plans for the coming week.'],
            ['name' => 'admission_followup_due', 'description' => 'Daily reminder to lead owners about admission follow-up tasks due today or overdue.'],
            ['name' => 'lead_application_request', 'description' => 'Asks an applicant to complete their admission application on the public self-service page.'],
        ];

        foreach ($types as $type) {
            NotificationType::updateOrCreate(
                ['name' => $type['name']],
                ['description' => $type['description'], 'is_active' => true]
            );
        }
    }
}
