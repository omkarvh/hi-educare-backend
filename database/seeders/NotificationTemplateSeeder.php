<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Seeder;

/**
 * Seeds PLATFORM-DEFAULT templates (school_id = NULL) that mirror the current
 * hardcoded notification strings, converted to {{variable}} placeholders.
 *
 * Seeded INACTIVE (is_active = false) on purpose: they serve as editable starting
 * content for the template editor and as an optional global rollout the superadmin
 * can switch on. While inactive they never resolve, so wiring notification classes
 * to the renderer leaves live behaviour byte-identical to the legacy hardcoded
 * messages (resolve() returns null → legacy fallback).
 *
 * Idempotent: re-running updates the defaults in place (keyed by type+channel).
 * It never touches school-owned overrides (school_id is not null for those).
 */
class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::defaults() as $typeName => $channels) {
            $typeId = NotificationType::where('name', $typeName)->value('id');

            if (!$typeId) {
                $this->command?->warn("NotificationTemplateSeeder: type '{$typeName}' not found, skipping.");
                continue;
            }

            foreach ($channels as $channel => $content) {
                NotificationTemplate::updateOrCreate(
                    [
                        'school_id'            => null,
                        'notification_type_id' => $typeId,
                        'channel'              => $channel,
                        'language'             => 'en',
                    ],
                    [
                        'subject'        => $content['subject'] ?? null,
                        'body'           => $content['body'] ?? null,
                        'provider'       => $content['provider'] ?? null,
                        'dlt_template_id'=> $content['dlt_template_id'] ?? null,
                        // Inactive by default — see class docblock. Activating a
                        // platform default rolls it out to all schools lacking an
                        // override; schools can also create their own active row.
                        'is_active'      => false,
                    ]
                );
            }
        }
    }

    /**
     * The platform-default template catalogue (type => channel => content).
     * Single source of truth — also consumed by insert-only data migrations
     * that backfill missing rows on existing installs without touching rows
     * the superadmin has already edited.
     *
     * @return array<string, array<string, array<string, string>>>
     */
    public static function defaults(): array
    {
        return [
            'exam_result' => [
                'email' => [
                    'subject' => 'Exam Result: {{exam}}',
                    'body'    => "Hello,\n\nThe result for {{exam}} has been published for {{student_name}}.\n\nPlease log in to the portal to view the detailed marksheet.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Dear {{student_name}}, your {{exam}} result has been published. Check portal for details.',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🎓 *Exam Result Declared*\n\nDear Parent,\nThe result for *{{exam}}* has been published for *{{student_name}}* ({{roll_no}}).\n\nPlease check the mobile app or portal for marksheet.",
                ],
                'push' => [
                    'subject' => '🎓 Exam Result Declared',
                    'body'    => 'The result for {{exam}} has been published for {{student_name}}.',
                ],
            ],

            'fee_submission' => [
                'email' => [
                    'subject' => 'Fee Receipt: Payment Successful',
                    'body'    => "Dear Parent,\n\nWe have received a fee payment of {{currency}}{{amount}} for {{student_name}}.\nClass/Sec: {{class}} - {{section}}\nReceipt No: {{receipt_no}}\nDate: {{payment_date}}\n\nThank you for your timely payment.\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Dear Parent, received Fee Amount {{currency}}{{amount}} for {{student_name}}. Receipt: {{receipt_no}}. Date: {{payment_date}}. - {{school_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "✅ *Fee Submission Successful*\n\nDear Parents,\nWe have received Fees Amount *{{currency}}{{amount}}* for *{{student_name}}* ({{class}}-{{section}}).\n\n🧾 *Receipt No:* {{receipt_no}}\n📅 *Date:* {{payment_date}}\n💳 *Mode:* {{payment_mode}}\n\nThank you,\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '💸 Payment Received',
                    'body'    => 'Received {{currency}}{{amount}} for {{student_name}}.',
                ],
            ],

            'fee_reminder_due' => [
                'email' => [
                    'subject' => 'Fee Reminder: {{currency}}{{amount}} pending for {{student_name}}',
                    'body'    => "Dear Parent,\n\nThis is a gentle reminder that a fee amount of {{currency}}{{amount}} is pending for {{student_name}}.\nPlease clear the dues at the earliest. Kindly ignore this message if already paid.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Fee Reminder: Please pay {{currency}}{{amount}} for {{student_name}} before due date. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📢 *Fee Reminder*\n\nDear Parent,\nPlease pay fee amount *{{currency}}{{amount}}* for *{{student_name}}*.\n\nIgnore if already paid.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📢 Fee Reminder',
                    'body'    => 'Please pay {{currency}}{{amount}} for {{student_name}}.',
                ],
            ],

            'student_attendance' => [
                'email' => [
                    'subject' => 'Attendance Alert: {{student_name}} marked {{status}} on {{date}}',
                    'body'    => "Dear Parent,\n\n{{student_full_name}} has been marked {{status}} on {{date}}.\n\nIf you believe this is an error, please contact the school office.\n\nRegards,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Attendance Alert: {{student_name}} was marked {{status}} on {{date}} at {{school_short_name}}.',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📢 *Attendance Alert*\n\nDear Parent,\nStudent *{{student_name}}* has been marked as *{{status}}* on *{{date}}*.\n\nRegards,\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📢 Attendance Alert',
                    'body'    => '{{student_name}} was marked {{status}} on {{date}}.',
                ],
            ],

            'student_absent' => [
                'email' => [
                    'subject' => 'Absence Notice: {{student_name}} was absent on {{date}}',
                    'body'    => "Dear Parent,\n\nThis is to inform you that {{student_full_name}} was marked ABSENT on {{date}}.\n\nPlease ensure the student attends regular classes, or contact the school office if this is an error.\n\nRegards,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Absent Notice: {{student_name}} was absent on {{date}} from {{school_short_name}}. Please contact admin if this is an error.',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🚫 *Absent Notice*\n\nDear Parent,\nThis is to inform you that *{{student_full_name}}* was marked *ABSENT* on *{{date}}*.\n\nPlease ensure the student attends regular classes.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '🚫 Absent Notice',
                    'body'    => '{{student_name}} was marked ABSENT on {{date}}.',
                ],
            ],

            'student_birthday' => [
                'email' => [
                    'subject' => 'Happy Birthday, {{student_name}}! 🎂',
                    'body'    => "Dear Parent,\n\nOn behalf of {{school_name}}, we wish {{student_full_name}} (Class: {{class}}-{{section}}) a very Happy Birthday!\n\nMay this year bring lots of happiness and success.\n\nWarm regards,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Dear Parent, {{school_name}} wishes {{student_name}} a very Happy Birthday! 🎂 Have a great day!',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🎂 *Happy Birthday!* 🥳\n\nDear Parents,\nOn behalf of *{{school_name}}*, we wish *{{student_full_name}}* (Class: {{class}}-{{section}}) a very Happy Birthday! 🎉\n\nMay this year bring lots of happiness and success.\n\nRegards,\n- *{{school_name}}*",
                ],
                'push' => [
                    'subject' => '🎂 Happy Birthday!',
                    'body'    => 'Wishing {{student_name}} a very Happy Birthday from {{school_short_name}}!',
                ],
            ],

            'staff_birthday' => [
                'email' => [
                    'subject' => 'Happy Birthday, {{staff_name}}! 🎂',
                    'body'    => "Dear {{staff_full_name}},\n\nOn behalf of {{school_name}}, we wish you a very Happy Birthday!\n\nMay this year bring lots of happiness and success.\n\nWarm regards,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Happy Birthday {{staff_name}}! 🎂 {{school_name}} wishes you a wonderful day!',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🎂 *Happy Birthday!* 🥳\n\nDear {{staff_full_name}},\nOn behalf of *{{school_name}}*, we wish you a very Happy Birthday! 🎉\n\nMay this year bring lots of happiness and success.\n\nRegards,\n- *{{school_name}}*",
                ],
                'push' => [
                    'subject' => '🎂 Happy Birthday!',
                    'body'    => 'Wishing you a very Happy Birthday from {{school_short_name}}!',
                ],
            ],

            'student_punch_out' => [
                'email' => [
                    'subject' => 'Punch-Out Alert: {{student_name}} left school at {{time}}',
                    'body'    => "Dear Parent,\n\n{{student_name}} has punched out of school at {{time}} on {{date}}.\n\nRegards,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Punch-Out Alert: {{student_name}} left school at {{time}} on {{date}}. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🚪 *Punch-Out Alert*\n\nDear Parent,\nStudent *{{student_name}}* has punched out at *{{time}}* on *{{date}}*.\n\nRegards,\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '🚪 Punch-Out Alert',
                    'body'    => '{{student_name}} left school at {{time}}.',
                ],
            ],

            'homework_assigned' => [
                'email' => [
                    'subject' => 'New {{subject}} Homework — due {{due_date}}',
                    'body'    => "Dear Student/Parent,\n\nNew homework has been assigned for {{student_name}}.\n\nSubject: {{subject}}\nClass: {{class}} - {{section}}\nTopic: {{topic}}\nDue Date: {{due_date}}\n\nKindly submit the homework before the due date.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'HW: New {{subject}} homework for {{student_name}}. Due: {{due_date}}. Check portal for details. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📚 *New Homework Assigned*\n\nDear Student/Parent,\nNew homework has been created for *{{student_name}}*.\n\n📖 *Subject:* {{subject}}\n🏫 *Class:* {{class}} - {{section}}\n📅 *Due Date:* {{due_date}}\n📝 *Topic:* {{topic}}\n\nKindly submit your homework before the due date.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📚 New Homework',
                    'body'    => 'New homework assigned to {{student_name}}. Due: {{due_date}}.',
                ],
            ],

            'behaviour_incident' => [
                'email' => [
                    'subject' => 'Behaviour Incident: {{incident_title}} ({{incident_type}})',
                    'body'    => "Dear Parent,\n\nA new behaviour incident has been recorded for {{student_full_name}}.\n\nIncident: {{incident_title}}\nType: {{incident_type}}\nDate: {{incident_date}}\nDetails: {{description}}\n\nPlease contact the school administration for more information.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Behav. Notice: A new {{incident_title}} ({{incident_type}}) incident has been recorded for {{student_name}} on {{incident_date}}. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "⚠️ *Behaviour Incident Assigned*\n\nA new *{{incident_title}}* behaviour incident ({{incident_type}}) is assigned.\n\n👤 *Student:* {{student_full_name}}\n📅 *Date:* {{incident_date}}\n📝 *Description:* {{description}}\n\nPlease contact the school administration for more details.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '⚠️ Behaviour Incident',
                    'body'    => 'A new {{incident_type}} incident has been assigned for {{student_name}}: {{incident_title}}.',
                ],
            ],

            'online_admission_submit' => [
                'email' => [
                    'subject' => 'Admission Enquiry Received — Ref #{{ref_no}}',
                    'body'    => "Dear {{parent_name}},\n\nYour admission enquiry for {{student_name}} has been successfully submitted on {{date}}.\n\nReference No: #{{ref_no}}\n\nOur admission team will contact you shortly.\n\nThank you,\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Dear {{parent_name}}, your admission form for {{student_name}} is submitted successfully. Ref: #{{ref_no}}. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📝 *Admission Enquiry Submitted*\n\nDear {{parent_name}},\nYour online admission enquiry for *{{student_name}}* has been received successfully.\n\n📅 *Date:* {{date}}\n🏫 *School:* {{school_name}}\n\nOur team will contact you shortly for further process.",
                ],
            ],

            'lead_application_request' => [
                'email' => [
                    'subject' => 'Complete your admission application — {{school_name}}',
                    'body'    => "Dear Parent,

We still need a few details to process the admission application for {{student_name}}.

Application No: {{application_no}}

Please complete it here: {{link}}

You will be asked for your application number and the mobile number you applied with. You can save part of it and come back later.

Thank you,
{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Please complete the admission application for {{student_name}}. App No: {{application_no}}. {{link}} - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📝 *Complete Your Admission Application*

Dear Parent,
We still need a few details for *{{student_name}}*.

🔗 {{link}}
🔢 *Application No:* {{application_no}}

You'll need the mobile number you applied with. You can save and come back later.

- {{school_name}}",
                ],
            ],

            'live_class_start' => [
                'email' => [
                    'subject' => 'Live Class Reminder: {{topic}} at {{time}}',
                    'body'    => "Hello {{student_name}},\n\nThis is a reminder that your live class is starting soon.\n\nSubject: {{subject}}\nTopic: {{topic}}\nStart Time: {{time}}\n\nJoin link: {{meeting_link}}\n\nSee you in class!\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Reminder: Live class for {{subject}} ({{student_name}}) is starting at {{time}}. Join: {{meeting_link}} - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "⏰ *Live Class Reminder*\n\nDear Student/Parent,\nLive class is starting soon for *{{student_name}}*.\n\n📖 *Subject:* {{subject}}\n📝 *Topic:* {{topic}}\n⏰ *Time:* {{time}}\n\n🔗 *Join Link:* {{meeting_link}}\n\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '⏰ Live Class Starting Soon',
                    'body'    => '{{subject}} live class for {{student_name}} starting at {{time}}.',
                ],
            ],

            'online_exam_publish' => [
                'email' => [
                    'subject' => 'Online Exam Scheduled: {{exam_title}}',
                    'body'    => "Dear Student/Parent,\n\nA new online exam has been scheduled for {{student_name}}.\n\nExam: {{exam_title}}\nSubject: {{subject}}\nClass: {{class}} - {{section}}\nStarts: {{start_time}}\nDuration: {{duration}} minutes\nTotal Marks: {{total_marks}}\n\nPlease log in on time to attempt the exam.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => "Online Exam: '{{exam_title}}' scheduled for {{student_name}} on {{start_time}}. Check portal. - {{school_short_name}}",
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📝 *New Online Exam Published*\n\nDear Student/Parent,\nA new online exam is scheduled for *{{student_name}}*.\n\n📖 *Subject:* {{subject}}\n📝 *Exam:* {{exam_title}}\n🕒 *Starts:* {{start_time}}\n⏱️ *Duration:* {{duration}} mins\n\nPlease attempt on time.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📝 New Online Exam',
                    'body'    => "{{exam_title}} scheduled for {{student_name}} on {{start_time}}.",
                ],
            ],

            'library_book_issue' => [
                'email' => [
                    'subject' => 'Library Book Issued: {{book_title}}',
                    'body'    => "Dear Parent,\n\nA library book has been issued to {{student_name}}.\n\nBook: {{book_title}}\nIssued on: {{issue_date}}\nReturn by: {{due_date}}\n\nPlease return the book on time to avoid fines.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => "Library: '{{book_title}}' issued to {{student_name}}. Return by {{due_date}}. - {{school_short_name}}",
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📚 *Library Book Issued*\n\nDear Parent,\nA library book has been issued to *{{student_name}}*.\n\n📖 *Book:* {{book_title}}\n📅 *Issued:* {{issue_date}}\n⏰ *Return by:* {{due_date}}\n\nPlease return on time to avoid fines.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📚 Library Book Issued',
                    'body'    => "'{{book_title}}' issued to {{student_name}}. Return by {{due_date}}.",
                ],
            ],

            'transport_fees' => [
                'email' => [
                    'subject' => 'Transport Fee Assigned for {{student_name}}',
                    'body'    => "Dear Parent,\n\nA transport fee has been assigned for {{student_name}}.\n\nRoute: {{route_name}}\nStop: {{stop_name}}\nMonthly Fee: {{currency}}{{amount}}\n\nPlease check the portal for payment details.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => 'Transport Fee: {{currency}}{{amount}}/month assigned for {{student_name}} ({{route_name}}). - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🚌 *Transport Fee Assigned*\n\nDear Parent,\nA transport fee has been assigned for *{{student_name}}*.\n\n🛣️ *Route:* {{route_name}}\n📍 *Stop:* {{stop_name}}\n💰 *Fee:* {{currency}}{{amount}} / month\n\nPlease check the portal for payment details.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '🚌 Transport Fee Assigned',
                    'body'    => '{{currency}}{{amount}}/month for {{student_name}} ({{route_name}}).',
                ],
            ],

            'bus_proximity_alert' => [
                'email' => [
                    'subject' => 'School Bus Approaching: {{distance}} km from {{stop_name}}',
                    'body'    => "Dear Parent,\n\nSchool bus {{vehicle_number}} is approximately {{distance}} km from {{stop_name}}.\n\nStudent: {{student_name}}\n\nPlease be ready at the stop.\n\n{{school_name}}",
                ],
                'sms' => [
                    'body' => '🚌 Bus Alert: {{vehicle_number}} is approx {{distance}} km from {{stop_name}}. Student: {{student_name}}. Arriving shortly. - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🚌 *School Bus Approaching*\n\nDear Parent,\nBus *{{vehicle_number}}* is approximately *{{distance}} km* from *{{stop_name}}*.\n\n👤 *Student:* {{student_name}}\n\nPlease be ready at the stop.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '🚌 Bus Approaching',
                    'body'    => 'Bus {{vehicle_number}} is {{distance}} km from {{stop_name}}.',
                ],
            ],

            'due_slip_generated' => [
                'email' => [
                    'subject' => 'Due Slip {{slip_code}} — {{month}}',
                    'body'    => "Dear Parent/Guardian,\n\nThis is to inform you about the pending fee dues for {{student_full_name}} (Admission No: {{admission_no}}).\n\nDue Slip No: {{slip_code}}\nMonth: {{month}}\nPrevious Due: {{currency}}{{previous_due}}\nCurrent Month: {{currency}}{{current_month_total}}\nTotal Due: {{currency}}{{total_due}}\n\nPlease clear the dues at the earliest.\n\n{{school_name}}",
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📋 *Due Slip - {{month}}*\n\nStudent: *{{student_full_name}}*\nAdmission No: {{admission_no}}\nSlip No: {{slip_code}}\n\nPrevious Due: *{{currency}}{{previous_due}}*\nCurrent Month: *{{currency}}{{current_month_total}}*\n*Total Due: {{currency}}{{total_due}}*\n\nPlease clear the dues at the earliest.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📋 Due Slip Generated',
                    'body'    => 'Pending dues of {{currency}}{{total_due}} for {{student_name}}. Slip No: {{slip_code}}.',
                ],
            ],

            'assessment_result_published' => [
                'email' => [
                    'subject' => 'Assessment Result: {{assessment_title}}',
                    'body'    => "Hello {{student_name}},\n\nA new assessment result has been published.\n\nAssessment: {{assessment_title}} ({{assessment_type}})\nSubject: {{subject}}\nDate: {{date}}\nResult: {{result_text}}\n\nKeep it up!\n{{school_name}}",
                ],
                'sms' => [
                    'body' => '{{student_name}} scored {{result_text}} in {{assessment_title}} ({{subject}}). - {{school_short_name}}',
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📋 *Assessment Result*\n\nDear Parent,\n*{{student_name}}* scored *{{result_text}}* in *{{assessment_title}}* ({{subject}}).\n\nRegards,\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📋 Result Published',
                    'body'    => '{{student_name}} scored {{result_text}} in {{assessment_title}}.',
                ],
            ],

            'login_credential' => [
                'email' => [
                    'subject' => 'Your login details for {{school_name}}',
                    'body'    => "Hello {{recipient_name}},\n\nYour account has been created at {{school_name}}. Here are your login details:\n\n{{credentials}}\n\nLogin here: {{login_url}}\n\nFor security, please change your password after your first login.\n\n{{school_name}}",
                ],
            ],

            'ptm_scheduled' => [
                'email' => [
                    'subject' => 'Parent–Teacher Meeting: {{meeting_title}}',
                    'body'    => "Dear Parent/Guardian,\n\nYou are invited to a Parent–Teacher Meeting for {{student_full_name}}.\n\nMeeting: {{meeting_title}}\nDate: {{meeting_date}}\nTime: {{meeting_time}}\nVenue: {{venue}}\n\nWe look forward to meeting you.\n{{school_name}}",
                ],
                'sms' => [
                    'body' => "PTM: You are invited to '{{meeting_title}}' for {{student_name}} on {{meeting_date}} at {{meeting_time}}. {{venue}}. - {{school_short_name}}",
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "🤝 *Parent–Teacher Meeting*\n\nDear Parent/Guardian,\nYou are invited to a PTM for *{{student_full_name}}*.\n\n📋 *Meeting:* {{meeting_title}}\n📅 *Date:* {{meeting_date}}\n⏰ *Time:* {{meeting_time}}\n📍 *Venue:* {{venue}}\n\nWe look forward to meeting you.\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '🤝 Parent–Teacher Meeting',
                    'body'    => '{{meeting_title}} on {{meeting_date}} at {{meeting_time}}.',
                ],
            ],

            'lesson_plan_reminder' => [
                'email' => [
                    'subject' => 'Lesson plans due for {{week_range}}',
                    'body'    => "Hello {{teacher_name}},\n\nThis is a reminder to submit your lesson plan(s) for {{week_range}}.\nYou have {{pending_count}} plan(s) still to submit.\n\nPlease submit by {{deadline_day}}, {{deadline_time}}.\nOpen the planner: {{portal_link}}\n\n- {{school_name}}",
                ],
                'sms' => [
                    'body' => "Reminder: submit your lesson plan(s) for {{week_range}} ({{pending_count}} pending) by {{deadline_day}} {{deadline_time}}. - {{school_short_name}}",
                ],
                'whatsapp' => [
                    'provider' => 'sendwapi',
                    'body'     => "📝 *Lesson Plan Reminder*\n\nHello {{teacher_name}},\nPlease submit your lesson plan(s) for *{{week_range}}*.\n\n📋 *Pending:* {{pending_count}}\n⏰ *Deadline:* {{deadline_day}} {{deadline_time}}\n\nOpen the planner: {{portal_link}}\n- {{school_name}}",
                ],
                'push' => [
                    'subject' => '📝 Lesson Plan Reminder',
                    'body'    => 'Submit your lesson plan(s) for {{week_range}} ({{pending_count}} pending).',
                ],
            ],
        ];
    }
}
