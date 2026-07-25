<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KnowledgeBase\KbCategory;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbTag;
use Illuminate\Support\Str;

class KnowledgeBaseSeeder extends Seeder
{
    /**
     * Seed the Knowledge Base with real system documentation.
     * All items are global (school_id = null) so every school sees them.
     */
    public function run(): void
    {
        $this->command->info('Seeding Knowledge Base...');

        // =====================================================================
        // TAGS
        // =====================================================================
        $tags = collect([
            'getting-started', 'setup', 'how-to', 'faq', 'troubleshooting',
            'admin', 'teacher', 'parent', 'student', 'fees',
            'reports', 'configuration', 'security', 'mobile-app', 'best-practices',
        ])->mapWithKeys(function ($tag) {
            return [$tag => KbTag::firstOrCreate(
                ['slug' => $tag],
                ['name' => ucwords(str_replace('-', ' ', $tag))]
            )];
        });

        // =====================================================================
        // CATEGORIES
        // =====================================================================
        $cats = [];

        $categoryData = [
            'getting-started' => ['name' => 'Getting Started', 'icon' => 'fas fa-rocket', 'description' => 'First-time setup guides and quick start tutorials', 'sort_order' => 1],
            'dashboard' => ['name' => 'Dashboard & Navigation', 'icon' => 'fas fa-tachometer-alt', 'description' => 'Understanding dashboards and navigating the system', 'sort_order' => 2],
            'student-management' => ['name' => 'Student Management', 'icon' => 'fas fa-user-graduate', 'description' => 'Admissions, profiles, promotions and student data', 'sort_order' => 3],
            'academics' => ['name' => 'Academics', 'icon' => 'fas fa-chalkboard-teacher', 'description' => 'Classes, sections, subjects and academic configuration', 'sort_order' => 4],
            'attendance' => ['name' => 'Attendance', 'icon' => 'fas fa-calendar-check', 'description' => 'Daily attendance, biometric integration and reports', 'sort_order' => 5],
            'fees-accounts' => ['name' => 'Fees & Accounts', 'icon' => 'fas fa-money-bill-wave', 'description' => 'Fee collection, receipts, payment gateways and reports', 'sort_order' => 6],
            'examinations' => ['name' => 'Examinations', 'icon' => 'fas fa-graduation-cap', 'description' => 'Exam setup, grading, marksheets and report cards', 'sort_order' => 7],
            'online-exams' => ['name' => 'Online Examinations', 'icon' => 'fas fa-laptop', 'description' => 'Online exam creation, proctoring and results', 'sort_order' => 8],
            'hr-staff' => ['name' => 'HR & Staff Management', 'icon' => 'fas fa-users-cog', 'description' => 'Staff profiles, payroll, leave management and roles', 'sort_order' => 9],
            'timetable' => ['name' => 'Timetable', 'icon' => 'fas fa-table', 'description' => 'Class and exam timetable management', 'sort_order' => 10],
            'library' => ['name' => 'Library', 'icon' => 'fas fa-book-open', 'description' => 'Book management, issue/return and library cards', 'sort_order' => 11],
            'transport' => ['name' => 'Transport', 'icon' => 'fas fa-bus-alt', 'description' => 'Routes, vehicles, driver allocation and GPS tracking', 'sort_order' => 12],
            'hostel' => ['name' => 'Hostel', 'icon' => 'fas fa-hotel', 'description' => 'Room allocation, hostel fees and management', 'sort_order' => 13],
            'homework' => ['name' => 'Homework', 'icon' => 'fas fa-edit', 'description' => 'Assignment creation, submission tracking and evaluation', 'sort_order' => 14],
            'notice-board' => ['name' => 'Notice Board & Communication', 'icon' => 'fas fa-bullhorn', 'description' => 'Notices, SMS notifications and announcements', 'sort_order' => 15],
            'study-center' => ['name' => 'Study Center', 'icon' => 'fas fa-book-reader', 'description' => 'Syllabus, study materials, live classes and content', 'sort_order' => 16],
            'documents' => ['name' => 'Documents & Certificates', 'icon' => 'fas fa-folder', 'description' => 'Transfer certificates, ID cards and document management', 'sort_order' => 17],
            'settings' => ['name' => 'Settings & Configuration', 'icon' => 'fas fa-cog', 'description' => 'School settings, roles, permissions and billing', 'sort_order' => 18],
            'mobile-apps' => ['name' => 'Mobile Apps', 'icon' => 'fas fa-mobile-alt', 'description' => 'Parent app, staff app features and usage guides', 'sort_order' => 19],
            'superadmin' => ['name' => 'Platform Administration', 'icon' => 'fas fa-shield-alt', 'description' => 'School management, plans, gateways and platform config (SuperAdmin)', 'sort_order' => 20, 'visibility' => 'admin'],
        ];

        foreach ($categoryData as $slug => $data) {
            $cats[$slug] = KbCategory::firstOrCreate(
                ['slug' => $slug, 'school_id' => null],
                array_merge($data, [
                    'is_active' => true,
                    'visibility' => $data['visibility'] ?? 'public',
                ])
            );
        }

        // =====================================================================
        // ARTICLES — Comprehensive system documentation
        // =====================================================================
        $articles = $this->getArticles();

        foreach ($articles as $a) {
            $article = KbArticle::firstOrCreate(
                ['slug' => Str::slug($a['title']), 'school_id' => null],
                [
                    'category_id'  => $cats[$a['category']]->id,
                    'title'        => $a['title'],
                    'content'      => $a['content'],
                    'excerpt'      => $a['excerpt'] ?? Str::limit(strip_tags($a['content']), 200),
                    'status'       => 'published',
                    'visibility'   => $a['visibility'] ?? 'public',
                    'is_pinned'    => $a['pinned'] ?? false,
                    'published_at' => now(),
                    'author_id'    => 1,
                ]
            );

            // Attach tags
            if (!empty($a['tags'])) {
                $tagIds = collect($a['tags'])->map(fn($t) => $tags[$t]->id)->toArray();
                $article->tags()->syncWithoutDetaching($tagIds);
            }
        }

        $this->command->info('✅ Knowledge Base seeded: ' . count($articles) . ' articles in ' . count($cats) . ' categories.');
    }

    /**
     * Returns all KB articles grouped by module.
     */
    private function getArticles(): array
    {
        return array_merge(
            $this->gettingStartedArticles(),
            $this->dashboardArticles(),
            $this->studentArticles(),
            $this->academicsArticles(),
            $this->attendanceArticles(),
            $this->feesArticles(),
            $this->examinationArticles(),
            $this->onlineExamArticles(),
            $this->hrStaffArticles(),
            $this->timetableArticles(),
            $this->libraryArticles(),
            $this->transportArticles(),
            $this->hostelArticles(),
            $this->homeworkArticles(),
            $this->noticeArticles(),
            $this->studyCenterArticles(),
            $this->documentsArticles(),
            $this->settingsArticles(),
            $this->mobileAppArticles(),
            $this->superAdminArticles(),
        );
    }

    // =========================================================================
    // GETTING STARTED
    // =========================================================================
    private function gettingStartedArticles(): array
    {
        return [
            [
                'category' => 'getting-started',
                'title' => 'Welcome to the School Management System',
                'pinned' => true,
                'sort' => 1,
                'tags' => ['getting-started', 'setup'],
                'content' => '<h2>Welcome!</h2>
<p>Welcome to your all-in-one School Management System. This platform helps you digitize every aspect of school administration — from admissions and fee collection to examinations and parent communication.</p>

<h3>What You Can Do</h3>
<ul>
    <li><strong>Student Management</strong> — Admissions, profiles, promotions, transfer certificates</li>
    <li><strong>Academics</strong> — Classes, sections, subjects, timetable, homework</li>
    <li><strong>Attendance</strong> — Daily/period-wise attendance with biometric support</li>
    <li><strong>Fee Collection</strong> — Online payments, receipts, payment plans, reminders</li>
    <li><strong>Examinations</strong> — Exam scheduling, grading, report cards, online exams</li>
    <li><strong>HR & Payroll</strong> — Staff management, payroll, leave management</li>
    <li><strong>Communication</strong> — Notices, SMS, parent app, and staff app</li>
    <li><strong>Library, Transport, Hostel</strong> — Complete auxiliary module management</li>
</ul>

<h3>Quick Start Checklist</h3>
<ol>
    <li>Complete your <strong>School Profile</strong> in Settings</li>
    <li>Set up <strong>Academic Session</strong> and classes/sections</li>
    <li>Add <strong>Subjects</strong> and assign to classes</li>
    <li>Add <strong>Students</strong> (bulk import available)</li>
    <li>Configure <strong>Fee Structure</strong></li>
    <li>Set up <strong>Staff & Roles</strong></li>
    <li>Share <strong>Parent App</strong> credentials with parents</li>
</ol>',
            ],
            [
                'category' => 'getting-started',
                'title' => 'First-Time School Setup Guide',
                'sort' => 2,
                'tags' => ['getting-started', 'setup', 'admin'],
                'content' => '<h2>Initial School Configuration</h2>
<p>After your school account is created by the platform administrator, follow these steps to set up your institution.</p>

<h3>Step 1: School Profile</h3>
<p>Navigate to <strong>Settings → School Profile</strong> and fill in:</p>
<ul>
    <li>School name, address, phone, email</li>
    <li>Upload your school logo and favicon</li>
    <li>Set the academic year start/end dates</li>
    <li>Add affiliation numbers (CBSE/ICSE/State Board)</li>
</ul>

<h3>Step 2: Academic Structure</h3>
<p>Go to <strong>Academics → Classes</strong> to create your class structure:</p>
<ul>
    <li>Add classes (e.g., Nursery, LKG, Class 1–12)</li>
    <li>Create sections for each class (A, B, C)</li>
    <li>Add subjects and assign them to classes</li>
    <li>Set medium of instruction if multi-language</li>
</ul>

<h3>Step 3: Fee Configuration</h3>
<p>Configure your fee structure in <strong>Fees → Fee Setup</strong>:</p>
<ul>
    <li>Create fee heads (Tuition, Transport, Lab, etc.)</li>
    <li>Set fee groups for different student categories</li>
    <li>Assign fee schedules (Monthly, Quarterly, Annual)</li>
    <li>Enable online payment gateway if needed</li>
</ul>

<h3>Step 4: User Accounts</h3>
<p>Create staff accounts in <strong>HR → Add Staff</strong>:</p>
<ul>
    <li>Add teachers with designation and department</li>
    <li>Assign roles (Teacher, Accountant, Librarian, etc.)</li>
    <li>Each staff member gets login credentials via email</li>
    <li>Parents get auto-generated credentials when students are admitted</li>
</ul>',
            ],
            [
                'category' => 'getting-started',
                'title' => 'Understanding User Roles & Permissions',
                'sort' => 3,
                'tags' => ['getting-started', 'security', 'admin'],
                'content' => '<h2>Role-Based Access Control</h2>
<p>The system uses a role-based permission model. Each user is assigned a role, and each role has specific permissions that control what features they can access.</p>

<h3>Default Roles</h3>
<table>
    <tr><th>Role</th><th>Description</th><th>Key Permissions</th></tr>
    <tr><td><strong>School Admin</strong></td><td>Full school access</td><td>All modules, settings, user management</td></tr>
    <tr><td><strong>Teacher</strong></td><td>Academic operations</td><td>Attendance, homework, marks entry, study materials</td></tr>
    <tr><td><strong>Accountant</strong></td><td>Financial operations</td><td>Fee collection, receipts, reports, accounts</td></tr>
    <tr><td><strong>Librarian</strong></td><td>Library management</td><td>Book management, issue/return, library reports</td></tr>
    <tr><td><strong>Receptionist</strong></td><td>Front desk operations</td><td>Student enquiries, visitor log, admissions</td></tr>
    <tr><td><strong>Parent</strong></td><td>Portal access</td><td>View child details, fees, attendance, exams</td></tr>
</table>

<h3>Customizing Permissions</h3>
<p>School Admins can customize what each role can see and do:</p>
<ol>
    <li>Go to <strong>Settings → Menu Builder</strong></li>
    <li>Select the role you want to customize</li>
    <li>Drag and drop menu items to add or remove access</li>
    <li>Save — changes take effect on next login</li>
</ol>

<p><strong>Important:</strong> Permissions are additive. A user sees the union of all permissions from all assigned roles.</p>',
            ],
        ];
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================
    private function dashboardArticles(): array
    {
        return [
            [
                'category' => 'dashboard',
                'title' => 'School Admin Dashboard Overview',
                'tags' => ['admin', 'getting-started'],
                'content' => '<h2>Your Command Center</h2>
<p>The School Admin Dashboard gives you an at-a-glance overview of your institution. Here is what each section shows:</p>

<h3>Quick Stats Cards</h3>
<ul>
    <li><strong>Total Students</strong> — Active enrolled students for the current session</li>
    <li><strong>Total Staff</strong> — All active staff members</li>
    <li><strong>Fee Collection</strong> — Total collected in the current month</li>
    <li><strong>Attendance Today</strong> — Present percentage for today</li>
</ul>

<h3>Charts & Graphs</h3>
<ul>
    <li><strong>Fee Collection Trend</strong> — Monthly collection graph</li>
    <li><strong>Gender Distribution</strong> — Pie chart of student demographics</li>
    <li><strong>Attendance Trends</strong> — Weekly/monthly attendance patterns</li>
</ul>

<h3>Quick Actions</h3>
<p>Use the sidebar to quickly navigate to any module. The search bar at the top lets you find specific students by name, admission number, or parent phone number.</p>

<h3>Pending Items</h3>
<p>The notification bell shows pending actions like leave requests awaiting approval. Click it to go directly to the approval page.</p>',
            ],
        ];
    }

    // =========================================================================
    // STUDENT MANAGEMENT
    // =========================================================================
    private function studentArticles(): array
    {
        return [
            [
                'category' => 'student-management',
                'title' => 'Adding New Students (Admissions)',
                'sort' => 1,
                'tags' => ['how-to', 'admin', 'student'],
                'content' => '<h2>Student Admission Process</h2>
<p>New students can be added individually or in bulk via Excel import.</p>

<h3>Individual Admission</h3>
<ol>
    <li>Go to <strong>Students → Add Student</strong></li>
    <li>Fill in the required fields:
        <ul>
            <li>First Name, Last Name, Date of Birth, Gender</li>
            <li>Class and Section (for current session)</li>
            <li>Admission Number (auto-generated or custom)</li>
            <li>Parent/Guardian details (name, phone, email)</li>
        </ul>
    </li>
    <li>Upload photo and documents (optional)</li>
    <li>Click <strong>Save</strong></li>
</ol>

<h3>Bulk Import via Excel</h3>
<ol>
    <li>Go to <strong>Students → Bulk Import</strong></li>
    <li>Download the sample Excel template</li>
    <li>Fill in student data following the template format</li>
    <li>Upload the completed file and click Import</li>
    <li>Review any errors and fix them before confirming</li>
</ol>

<h3>Parent Account Creation</h3>
<p>When a student is admitted, a parent account is <strong>automatically created</strong> using the parent\'s email or phone number. Login credentials are sent via SMS/email. Parents can then log in to the Parent Portal or mobile app to track their child\'s progress.</p>',
            ],
            [
                'category' => 'student-management',
                'title' => 'Student Promotion & Session Transfer',
                'sort' => 2,
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>End-of-Year Promotion</h2>
<p>At the end of the academic year, promote students to the next class:</p>

<ol>
    <li>Go to <strong>Students → Promote Students</strong></li>
    <li>Select the <strong>current class and section</strong></li>
    <li>The system shows all students with their exam results</li>
    <li>Select which students to promote, set their new class/section</li>
    <li>Mark failed students as "Retained" if needed</li>
    <li>Click <strong>Promote</strong></li>
</ol>

<h3>Important Notes</h3>
<ul>
    <li>Always create the <strong>new academic session</strong> before promoting</li>
    <li>Promotion copies student data to the new session; old records are preserved</li>
    <li>Fee structures need to be set up for the new session separately</li>
    <li>Students not promoted remain in their current class for the new session</li>
</ul>',
            ],
            [
                'category' => 'student-management',
                'title' => 'Student Profile & Documents',
                'sort' => 3,
                'tags' => ['how-to', 'student'],
                'content' => '<h2>Managing Student Profiles</h2>
<p>Each student has a comprehensive profile page with multiple tabs:</p>

<h3>Profile Tabs</h3>
<ul>
    <li><strong>Personal Info</strong> — Name, DOB, blood group, religion, category, address</li>
    <li><strong>Parent/Guardian</strong> — Father, mother, guardian details with contact info</li>
    <li><strong>Fees</strong> — Fee payment history, pending dues, receipts</li>
    <li><strong>Attendance</strong> — Monthly attendance report with calendar view</li>
    <li><strong>Exam Results</strong> — All exam scores and report cards</li>
    <li><strong>Documents</strong> — Uploaded documents (birth certificate, previous marksheets)</li>
    <li><strong>Siblings</strong> — Linked sibling records</li>
    <li><strong>Transport</strong> — Bus route and stop assignment</li>
</ul>

<h3>Editing Student Data</h3>
<p>Click the <strong>Edit</strong> button on any student\'s profile to update their information. Changes are logged in the audit trail. Sensitive fields like admission number require admin permission to modify.</p>',
            ],
        ];
    }

    // =========================================================================
    // ACADEMICS
    // =========================================================================
    private function academicsArticles(): array
    {
        return [
            [
                'category' => 'academics',
                'title' => 'Setting Up Classes, Sections & Subjects',
                'sort' => 1,
                'tags' => ['setup', 'admin'],
                'content' => '<h2>Academic Structure Setup</h2>

<h3>Creating Classes</h3>
<ol>
    <li>Go to <strong>Academics → Classes</strong></li>
    <li>Click <strong>Add Class</strong></li>
    <li>Enter the class name (e.g., "Class 1", "Nursery")</li>
    <li>Add sections (A, B, C) with optional nicknames</li>
    <li>Set the class teacher for each section</li>
</ol>

<h3>Managing Subjects</h3>
<ol>
    <li>Go to <strong>Academics → Subjects</strong></li>
    <li>Add subjects with name, code, and type (Theory/Practical/Both)</li>
    <li>Assign subjects to specific classes</li>
    <li>Set subject teachers for each class-section combination</li>
</ol>

<h3>Assign Electives</h3>
<p>For higher classes with optional subjects:</p>
<ol>
    <li>Go to <strong>Academics → Assign Electives</strong></li>
    <li>Select the class and available elective subjects</li>
    <li>Assign individual students to their chosen electives</li>
</ol>',
            ],
        ];
    }

    // =========================================================================
    // ATTENDANCE
    // =========================================================================
    private function attendanceArticles(): array
    {
        return [
            [
                'category' => 'attendance',
                'title' => 'Taking Daily Attendance',
                'sort' => 1,
                'tags' => ['how-to', 'teacher'],
                'content' => '<h2>Daily Attendance</h2>
<p>Teachers or administrators can mark daily attendance for any class and section.</p>

<h3>How to Mark Attendance</h3>
<ol>
    <li>Go to <strong>Attendance → Take Attendance</strong></li>
    <li>Select the <strong>Class, Section</strong>, and <strong>Date</strong></li>
    <li>The system loads all students in that section</li>
    <li>Mark each student as <strong>Present (P)</strong>, <strong>Absent (A)</strong>, <strong>Late (L)</strong>, or <strong>Half-Day (H)</strong></li>
    <li>Click <strong>Save Attendance</strong></li>
</ol>

<h3>Biometric Attendance</h3>
<p>If your school uses biometric devices:</p>
<ul>
    <li>Attendance is synced automatically from registered devices</li>
    <li>Go to <strong>Settings → Biometric Devices</strong> to add and configure devices</li>
    <li>Students and staff must register their fingerprints on the device first</li>
    <li>The sync agent pushes data to the server at configured intervals</li>
</ul>

<h3>Attendance Reports</h3>
<p>View detailed reports in <strong>Attendance → Reports</strong>:</p>
<ul>
    <li>Class-wise daily summary</li>
    <li>Student-wise monthly report</li>
    <li>Absentee list for SMS alerts</li>
</ul>',
            ],
        ];
    }

    // =========================================================================
    // FEES & ACCOUNTS
    // =========================================================================
    private function feesArticles(): array
    {
        return [
            [
                'category' => 'fees-accounts',
                'title' => 'Fee Structure Setup & Configuration',
                'sort' => 1,
                'tags' => ['setup', 'admin', 'fees'],
                'content' => '<h2>Setting Up Your Fee Structure</h2>

<h3>Step 1: Fee Heads</h3>
<p>Create fee categories in <strong>Fees → Fee Heads</strong>:</p>
<ul>
    <li>Tuition Fee, Admission Fee, Exam Fee</li>
    <li>Transport Fee, Library Fee, Lab Fee</li>
    <li>Any custom fee heads your school requires</li>
</ul>

<h3>Step 2: Fee Groups</h3>
<p>Create fee groups in <strong>Fees → Fee Groups</strong> for different student categories:</p>
<ul>
    <li>General, SC/ST, Staff Children, Sibling Discount</li>
    <li>Each group can have different fee amounts</li>
</ul>

<h3>Step 3: Fee Assignment</h3>
<ol>
    <li>Go to <strong>Fees → Assign Fees</strong></li>
    <li>Select class and fee group</li>
    <li>Set amounts for each fee head</li>
    <li>Configure installment schedule (Monthly/Quarterly/Annual)</li>
    <li>Set due dates and late fee penalties</li>
</ol>

<h3>Online Payment Gateway</h3>
<p>Enable online payments in <strong>Settings → Payment Gateway</strong>. Supported gateways include Razorpay, PayU, Stripe, and Instamojo. Parents can pay fees directly from the Parent App.</p>',
            ],
            [
                'category' => 'fees-accounts',
                'title' => 'Collecting Fees & Generating Receipts',
                'sort' => 2,
                'tags' => ['how-to', 'fees'],
                'content' => '<h2>Fee Collection Process</h2>

<h3>Collecting Fees at Counter</h3>
<ol>
    <li>Go to <strong>Fees → Collect Fee</strong></li>
    <li>Search for the student by name, admission number, or parent phone</li>
    <li>View pending fees with due dates</li>
    <li>Select the fees to collect, enter amount</li>
    <li>Choose payment mode (Cash, Cheque, Bank Transfer, Online)</li>
    <li>Partial payments are supported — pay any amount and carry forward the balance</li>
    <li>Click <strong>Collect</strong> to generate the receipt</li>
</ol>

<h3>Fee Receipt</h3>
<p>After collection, a printable receipt is generated showing:</p>
<ul>
    <li>Receipt number, date, student and parent details</li>
    <li>Fee breakdown with amounts</li>
    <li>Payment mode and transaction reference</li>
    <li>Balance amount if partial payment</li>
</ul>

<h3>Fee Reports</h3>
<ul>
    <li><strong>Daily Collection Report</strong> — Shows all collections for a date</li>
    <li><strong>Defaulter List</strong> — Students with overdue fees</li>
    <li><strong>Class-wise Collection</strong> — Summary by class</li>
    <li><strong>Head-wise Report</strong> — Breakdown by fee head</li>
</ul>',
            ],
        ];
    }

    // =========================================================================
    // EXAMINATIONS
    // =========================================================================
    private function examinationArticles(): array
    {
        return [
            [
                'category' => 'examinations',
                'title' => 'Exam Setup & Marks Entry',
                'sort' => 1,
                'tags' => ['how-to', 'admin', 'teacher'],
                'content' => '<h2>Examination Management</h2>

<h3>Creating an Exam</h3>
<ol>
    <li>Go to <strong>Exams → Exam Setup</strong></li>
    <li>Click <strong>Add Exam</strong></li>
    <li>Enter exam name (e.g., "Unit Test 1", "Mid-Term", "Annual Exam")</li>
    <li>Set the exam term and date range</li>
    <li>Assign classes/sections that participate</li>
    <li>Configure subjects with max marks, passing marks</li>
</ol>

<h3>Entering Marks</h3>
<ol>
    <li>Go to <strong>Exams → Marks Entry</strong></li>
    <li>Select Exam, Class, Section, and Subject</li>
    <li>Enter marks for each student</li>
    <li>The system auto-calculates grade/percentage based on your grading scale</li>
    <li>Save marks — teachers can only edit their assigned subjects</li>
</ol>

<h3>Grading System</h3>
<p>Configure grade scales in <strong>Exams → Grade Setup</strong>:</p>
<ul>
    <li>Define grade ranges (A+: 90-100, A: 80-89, etc.)</li>
    <li>Set grade points for GPA calculation</li>
    <li>Multiple grading systems can exist for different exam types</li>
</ul>

<h3>Report Cards</h3>
<p>Generate and print report cards in <strong>Exams → Report Cards</strong>. Multiple customizable templates are available. You can include attendance, teacher remarks, and co-curricular grades.</p>',
            ],
        ];
    }

    // =========================================================================
    // ONLINE EXAMS
    // =========================================================================
    private function onlineExamArticles(): array
    {
        return [
            [
                'category' => 'online-exams',
                'title' => 'Creating & Managing Online Exams',
                'tags' => ['how-to', 'admin', 'teacher'],
                'content' => '<h2>Online Examination System</h2>
<p>Create MCQ-based online exams that students can take from their devices.</p>

<h3>Creating an Online Exam</h3>
<ol>
    <li>Go to <strong>Online Exams → Create Exam</strong></li>
    <li>Enter exam title, subject, class, and duration</li>
    <li>Set start/end time window for the exam</li>
    <li>Add questions:
        <ul>
            <li>Multiple Choice (single/multi answer)</li>
            <li>True/False questions</li>
            <li>Set marks per question and negative marking</li>
        </ul>
    </li>
    <li>Configure settings:
        <ul>
            <li>Enable/disable random question order</li>
            <li>Allow/prevent question navigation</li>
            <li>Set attempt limit</li>
            <li>Enable webcam proctoring</li>
        </ul>
    </li>
    <li>Publish the exam</li>
</ol>

<h3>Proctoring Features</h3>
<ul>
    <li><strong>Webcam Monitoring</strong> — Face detection ensures the student is present</li>
    <li><strong>Tab Switch Detection</strong> — Flags if a student switches browser tabs</li>
    <li><strong>Auto-Submit</strong> — Exam auto-submits when time expires</li>
    <li><strong>Violation Log</strong> — Review all flagged violations after the exam</li>
</ul>

<h3>Results</h3>
<p>Results are auto-calculated and available in <strong>Online Exams → Results</strong>. View individual scores, class averages, question-wise analysis, and export to PDF/Excel.</p>',
            ],
        ];
    }

    // =========================================================================
    // HR & STAFF
    // =========================================================================
    private function hrStaffArticles(): array
    {
        return [
            [
                'category' => 'hr-staff',
                'title' => 'Staff Management & Payroll',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>HR & Staff Module</h2>

<h3>Adding Staff</h3>
<ol>
    <li>Go to <strong>HR → Add Staff</strong></li>
    <li>Enter personal details, qualifications, and contact info</li>
    <li>Assign department, designation, and date of joining</li>
    <li>Set salary details and bank account info</li>
    <li>Assign role (Teacher, Accountant, Librarian, etc.)</li>
    <li>Save — login credentials are emailed to the staff member</li>
</ol>

<h3>Payroll Management</h3>
<ol>
    <li>Go to <strong>HR → Payroll</strong></li>
    <li>Select month and year</li>
    <li>View/edit salary components (basic, allowances, deductions)</li>
    <li>Generate payslips for all or selected staff</li>
    <li>Print or email payslips directly</li>
</ol>

<h3>Leave Management</h3>
<ul>
    <li><strong>Leave Types</strong> — Configure casual, sick, earned leave quotas</li>
    <li><strong>Apply Leave</strong> — Staff applies via their profile or mobile app</li>
    <li><strong>Approve/Reject</strong> — Admins see pending leaves on the dashboard bell icon</li>
    <li><strong>Leave Balance</strong> — Auto-tracked and visible on staff profiles</li>
</ul>',
            ],
        ];
    }

    // =========================================================================
    // TIMETABLE
    // =========================================================================
    private function timetableArticles(): array
    {
        return [
            [
                'category' => 'timetable',
                'title' => 'Creating Class Timetables',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Timetable Management</h2>

<h3>Setting Up Periods</h3>
<ol>
    <li>Go to <strong>Timetable → Period Setup</strong></li>
    <li>Define period timings (e.g., Period 1: 9:00–9:40)</li>
    <li>Add break/lunch periods</li>
    <li>Configure different schedules for different days if needed</li>
</ol>

<h3>Assigning Timetable</h3>
<ol>
    <li>Go to <strong>Timetable → Class Timetable</strong></li>
    <li>Select the class and section</li>
    <li>For each day and period, assign a subject and teacher</li>
    <li>The system warns if a teacher is double-booked</li>
    <li>Save to publish the timetable</li>
</ol>

<p>Parents and students can view the timetable from their portal and mobile app.</p>',
            ],
        ];
    }

    // =========================================================================
    // LIBRARY
    // =========================================================================
    private function libraryArticles(): array
    {
        return [
            [
                'category' => 'library',
                'title' => 'Library Management Guide',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Library Module</h2>

<h3>Adding Books</h3>
<ol>
    <li>Go to <strong>Library → Add Book</strong></li>
    <li>Enter book title, author, ISBN, publisher, edition</li>
    <li>Set category, rack/shelf location, and quantity</li>
    <li>Upload book cover image (optional)</li>
</ol>

<h3>Issue & Return</h3>
<ol>
    <li>Go to <strong>Library → Issue Book</strong></li>
    <li>Search for the student or staff member</li>
    <li>Search for the book by title, ISBN, or accession number</li>
    <li>Set the due date and issue the book</li>
    <li>For returns, go to <strong>Library → Return Book</strong> and scan or search</li>
</ol>

<h3>Overdue & Fine Management</h3>
<ul>
    <li>Configure fine per day for overdue books in Library Settings</li>
    <li>The system auto-calculates fines on return</li>
    <li>View overdue reports in <strong>Library → Reports</strong></li>
</ul>',
            ],
        ];
    }

    // =========================================================================
    // TRANSPORT
    // =========================================================================
    private function transportArticles(): array
    {
        return [
            [
                'category' => 'transport',
                'title' => 'Transport & Bus Route Management',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Transport Module</h2>

<h3>Setting Up Routes</h3>
<ol>
    <li>Go to <strong>Transport → Routes</strong></li>
    <li>Add a route with name and fare</li>
    <li>Add stops along the route with pickup/drop timings</li>
    <li>Assign vehicles and drivers to routes</li>
</ol>

<h3>Assigning Students</h3>
<ol>
    <li>Go to <strong>Transport → Assign Students</strong></li>
    <li>Select the route and stop</li>
    <li>Assign students who use that transport route</li>
    <li>Transport fee is automatically linked to their fee structure</li>
</ol>

<h3>Live Bus Tracking</h3>
<p>If GPS devices are installed on buses, parents can track the bus in real-time from the Parent App. Configure GPS device connections in <strong>Transport → GPS Settings</strong>.</p>',
            ],
        ];
    }

    // =========================================================================
    // HOSTEL
    // =========================================================================
    private function hostelArticles(): array
    {
        return [
            [
                'category' => 'hostel',
                'title' => 'Hostel Room & Student Allocation',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Hostel Management</h2>

<h3>Setting Up Hostel</h3>
<ol>
    <li>Go to <strong>Hostel → Hostel Setup</strong></li>
    <li>Add hostels with name, type (Boys/Girls), and warden</li>
    <li>Add rooms with room number, type (Single/Double/Dormitory), and capacity</li>
    <li>Set hostel fee in the Fee Heads section</li>
</ol>

<h3>Room Allocation</h3>
<ol>
    <li>Go to <strong>Hostel → Allocate Room</strong></li>
    <li>Select the student and assign a room</li>
    <li>The system tracks room occupancy and prevents over-allocation</li>
    <li>Hostel fee is auto-linked to the student\'s fee account</li>
</ol>

<p>Parents can view their child\'s hostel and room details from the Parent Portal.</p>',
            ],
        ];
    }

    // =========================================================================
    // HOMEWORK
    // =========================================================================
    private function homeworkArticles(): array
    {
        return [
            [
                'category' => 'homework',
                'title' => 'Creating & Managing Homework',
                'tags' => ['how-to', 'teacher'],
                'content' => '<h2>Homework Module</h2>

<h3>Assigning Homework</h3>
<ol>
    <li>Go to <strong>Homework → Add Homework</strong></li>
    <li>Select class, section, and subject</li>
    <li>Enter title, description, and due date</li>
    <li>Attach files (PDF, images, documents) if needed</li>
    <li>Click <strong>Save</strong> — students and parents are notified</li>
</ol>

<h3>Tracking Submissions</h3>
<p>View submission status in <strong>Homework → Submissions</strong>. Track which students have viewed and submitted their homework. Add evaluation remarks and marks for each submission.</p>

<h3>Parent & Student View</h3>
<p>Parents and students see assigned homework in their portal and mobile app with:</p>
<ul>
    <li>Subject, title, and description</li>
    <li>Due date with countdown</li>
    <li>Downloadable attachments</li>
    <li>Submission status</li>
</ul>',
            ],
        ];
    }

    // =========================================================================
    // NOTICE BOARD
    // =========================================================================
    private function noticeArticles(): array
    {
        return [
            [
                'category' => 'notice-board',
                'title' => 'Notices, SMS & Communication',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Communication Tools</h2>

<h3>Notice Board</h3>
<ol>
    <li>Go to <strong>Notice Board → Add Notice</strong></li>
    <li>Enter title, content, and publish date</li>
    <li>Select target audience (All, Specific Classes, Staff Only)</li>
    <li>Attach files if needed</li>
    <li>Notices appear in the Parent Portal and mobile apps</li>
</ol>

<h3>SMS Notifications</h3>
<p>The system can send automated SMS for:</p>
<ul>
    <li><strong>Absentee Alerts</strong> — Parents notified when child is absent</li>
    <li><strong>Fee Reminders</strong> — Due date and overdue reminders</li>
    <li><strong>Exam Results</strong> — Score notification after results publish</li>
    <li><strong>Custom SMS</strong> — Bulk SMS to selected classes or individuals</li>
</ul>

<p>Configure SMS gateway in <strong>Settings → SMS Gateway</strong>. Supported: MSG91, Twilio, TextLocal, and custom HTTP APIs.</p>',
            ],
        ];
    }

    // =========================================================================
    // STUDY CENTER
    // =========================================================================
    private function studyCenterArticles(): array
    {
        return [
            [
                'category' => 'study-center',
                'title' => 'Study Materials & Live Classes',
                'tags' => ['how-to', 'teacher'],
                'content' => '<h2>Study Center</h2>

<h3>Uploading Study Materials</h3>
<ol>
    <li>Go to <strong>Study Center → Add Material</strong></li>
    <li>Select class, section, and subject</li>
    <li>Enter title and description</li>
    <li>Upload files (PDF, PPT, DOC, videos) or add YouTube/external links</li>
    <li>Organize materials into syllabus chapters</li>
</ol>

<h3>Syllabus Management</h3>
<p>Create a structured syllabus for each subject in <strong>Study Center → Syllabus</strong>. Add units, chapters, and topics. Attach study materials directly to syllabus topics for organized learning.</p>

<h3>Live Classes</h3>
<ol>
    <li>Go to <strong>Study Center → Schedule Live Class</strong></li>
    <li>Set date, time, duration, and meeting platform</li>
    <li>Add the meeting link (Zoom, Google Meet, etc.)</li>
    <li>Students and parents see scheduled classes in their portal</li>
    <li>Click the link to join at the scheduled time</li>
</ol>',
            ],
        ];
    }

    // =========================================================================
    // DOCUMENTS & CERTIFICATES
    // =========================================================================
    private function documentsArticles(): array
    {
        return [
            [
                'category' => 'documents',
                'title' => 'Transfer Certificates, ID Cards & Documents',
                'tags' => ['how-to', 'admin'],
                'content' => '<h2>Document Management</h2>

<h3>Transfer Certificate (TC)</h3>
<ol>
    <li>Go to <strong>Documents → Transfer Certificate</strong></li>
    <li>Search for the student</li>
    <li>Fill in or verify TC details (conduct, reason for leaving, etc.)</li>
    <li>Generate and print the TC in official format</li>
    <li>The student\'s status is updated to "Left"</li>
</ol>

<h3>Student ID Cards</h3>
<ol>
    <li>Go to <strong>Documents → ID Cards</strong></li>
    <li>Select class/section or individual students</li>
    <li>Choose the ID card template</li>
    <li>Generate and print cards (supports bulk printing)</li>
</ol>

<h3>Student Documents</h3>
<p>Upload and manage student documents (birth certificate, previous school records, medical records) in the student profile\'s Documents tab. Parents can view their uploaded documents from the parent portal.</p>',
            ],
        ];
    }

    // =========================================================================
    // SETTINGS
    // =========================================================================
    private function settingsArticles(): array
    {
        return [
            [
                'category' => 'settings',
                'title' => 'School Settings & Configuration',
                'tags' => ['admin', 'configuration'],
                'content' => '<h2>System Settings</h2>

<h3>School Profile</h3>
<p>In <strong>Settings → School Profile</strong>, configure:</p>
<ul>
    <li>School name, address, contact details</li>
    <li>Logo and favicon (appears on reports, receipts, and portal)</li>
    <li>Academic year settings</li>
    <li>Board affiliation details</li>
</ul>

<h3>Academic Session</h3>
<p>Manage academic sessions in <strong>Settings → Session</strong>. Create new sessions, set the active session, and archive old ones. All module data is session-scoped.</p>

<h3>Menu Builder (Role Permissions)</h3>
<p>Configure which modules each role can access in <strong>Settings → Menu Builder</strong>:</p>
<ol>
    <li>Select a role (Teacher, Accountant, etc.)</li>
    <li>Drag module items from Available to Assigned</li>
    <li>Reorder items as desired</li>
    <li>Save — the sidebar menu updates for all users with that role</li>
</ol>

<h3>Billing & Subscription</h3>
<p>View your current plan, usage, and subscription status. Upgrade plans or renew subscriptions from the billing section. Invoice history is available for download.</p>',
            ],
        ];
    }

    // =========================================================================
    // MOBILE APPS
    // =========================================================================
    private function mobileAppArticles(): array
    {
        return [
            [
                'category' => 'mobile-apps',
                'title' => 'Parent App — Complete Guide',
                'sort' => 1,
                'tags' => ['parent', 'mobile-app'],
                'content' => '<h2>Parent Mobile App</h2>
<p>The Parent App gives parents real-time access to their child\'s school information.</p>

<h3>Features Available</h3>
<ul>
    <li><strong>Dashboard</strong> — Quick overview of attendance, fees, and upcoming events</li>
    <li><strong>Attendance</strong> — Daily attendance with monthly calendar view</li>
    <li><strong>Fees</strong> — View pending fees and pay online directly from the app</li>
    <li><strong>Exam Results</strong> — View exam scores and download report cards</li>
    <li><strong>Homework</strong> — View assigned homework and due dates</li>
    <li><strong>Timetable</strong> — View class schedule</li>
    <li><strong>Notices</strong> — Read school announcements and updates</li>
    <li><strong>Live Bus Tracking</strong> — Track school bus in real-time (if GPS enabled)</li>
    <li><strong>Study Materials</strong> — Access uploaded study resources and live class links</li>
    <li><strong>Multiple Children</strong> — Switch between children if multiple enrolled</li>
</ul>

<h3>Login Credentials</h3>
<p>Parents receive login credentials via SMS/email when their child is admitted. Use the registered phone number or email as username and the auto-generated or custom password to log in.</p>',
            ],
            [
                'category' => 'mobile-apps',
                'title' => 'Staff App — Complete Guide',
                'sort' => 2,
                'tags' => ['teacher', 'mobile-app'],
                'content' => '<h2>Staff Mobile App</h2>
<p>The Staff App provides teachers and staff with mobile access to their daily tasks.</p>

<h3>Features Available</h3>
<ul>
    <li><strong>Dashboard</strong> — Today\'s classes, pending tasks, announcements</li>
    <li><strong>Take Attendance</strong> — Mark daily attendance from the phone</li>
    <li><strong>Homework</strong> — Create and manage homework assignments</li>
    <li><strong>Timetable</strong> — View personal teaching schedule</li>
    <li><strong>Marks Entry</strong> — Enter exam marks on mobile</li>
    <li><strong>Notices</strong> — View staff-specific announcements</li>
    <li><strong>Leave Management</strong> — Apply for leaves and view balance</li>
    <li><strong>My Profile</strong> — View profile, payslips, attendance</li>
    <li><strong>Knowledge Base</strong> — Access help articles and guides</li>
</ul>

<h3>Login</h3>
<p>Staff log in using their email and password set during account creation. Contact your school administrator if you need a password reset.</p>',
            ],
        ];
    }

    // =========================================================================
    // PLATFORM ADMINISTRATION (SuperAdmin)
    // =========================================================================
    private function superAdminArticles(): array
    {
        return [
            [
                'category' => 'superadmin',
                'title' => 'Platform Administration Guide',
                'visibility' => 'admin',
                'tags' => ['admin', 'configuration'],
                'content' => '<h2>SuperAdmin Panel</h2>
<p>The SuperAdmin panel manages the entire SaaS platform — all schools, plans, and system configurations.</p>

<h3>Managing Schools</h3>
<ul>
    <li><strong>Add School</strong> — Create new school accounts with admin credentials</li>
    <li><strong>View/Edit</strong> — Update school details, toggle active status</li>
    <li><strong>Assign Plan</strong> — Set subscription plan and expiry</li>
    <li><strong>Impersonate</strong> — Log in as school admin for support</li>
</ul>

<h3>Subscription Plans</h3>
<p>Create and manage plans in <strong>Manage Plans</strong>:</p>
<ul>
    <li>Set plan name, price, duration, and feature limits</li>
    <li>Configure student/staff caps per plan</li>
    <li>Enable/disable specific modules per plan</li>
</ul>

<h3>Payment & SMS Gateways</h3>
<ul>
    <li><strong>Payment Gateways</strong> — Configure Razorpay, Stripe, PayU credentials</li>
    <li><strong>SMS Gateways</strong> — Set up MSG91, Twilio, or custom HTTP gateways</li>
    <li>Schools inherit platform gateway settings or can override with their own</li>
</ul>

<h3>Platform Settings</h3>
<ul>
    <li>Application name, logo, and branding</li>
    <li>SMTP email configuration</li>
    <li>Default timezone and date format</li>
    <li>Server health monitoring and maintenance mode</li>
</ul>',
            ],
        ];
    }
}
