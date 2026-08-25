<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class MasterMenuSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding the master menu items palette...');

        // Clear existing menu data for a clean seed
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        RoleMenuStructure::truncate();
        MasterMenuItem::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Create every possible menu item (the "palette")
        $palette = $this->getPaletteData();
        foreach ($palette as $item) {
            MasterMenuItem::create($item);
        }

        // Store all created menu items in a collection, keyed by their unique name for fast lookup.
        $allItems = MasterMenuItem::all()->keyBy('name');

        $this->command->info('Palette created. Building default menu for school_admin...');

        // 2. Find the global 'school_admin' role
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) {
            $this->command->error('Could not find the "school_admin" role to create a default menu. Please ensure it exists.');
            return;
        }

        // 3. Get the default structure definition
        $structure = $this->getAdminMenuData();

        // 4. Recursively build the menu structure in the database
        $this->createStructureForRole($adminRole, $structure, $allItems);

        $this->command->info('Default menu for school_admin created successfully! ✅');
    }

    /**
     * Recursively creates the menu structure for a given role.
     *
     * @param Role $role The role to create the menu for.
     * @param array $structure The nested array defining the menu structure.
     * @param \Illuminate\Support\Collection $allItems A collection of all master items, keyed by name.
     * @param int|null $parentId The ID of the parent menu item in the `role_menu_structure` table.
     */
    private function createStructureForRole(Role $role, array $structure, $allItems, $parentId = null): void
    {
        $order = 1;
        foreach ($structure as $name => $details) {
            $menuItem = $allItems->get($name); // Efficiently get item by name

            if ($menuItem) {
                $parentEntry = RoleMenuStructure::create([
                    'role_id' => $role->id,
                    'master_menu_item_id' => $menuItem->id,
                    'parent_id' => $parentId,
                    'order' => $order++,
                ]);

                if (!empty($details['items'])) {
                    // Pass the new parent's ID for the recursive call
                    $this->createStructureForRole($role, $details['items'], $allItems, $parentEntry->id);
                }
            } else {
                $this->command->warn("Menu item '{$name}' not found in palette. Skipping.");
            }
        }
    }

    /**
     * Returns a flat list of ALL possible menu items for the palette.
     */
    private function getPaletteData(): array
    {
        return [
            // Headers
            ['name' => 'MANAGEMENT', 'is_header' => true],
            ['name' => 'MODULES', 'is_header' => true],
            ['name' => 'SYSTEM', 'is_header' => true],

            // Parent Groups
            ['name' => 'Front Office', 'icon' => 'fas fa-fw fa-desktop'],
            ['name' => 'Student Information', 'icon' => 'fas fa-fw fa-user-graduate'],
            ['name' => 'Academics', 'icon' => 'fas fa-fw fa-school'],
            ['name' => 'Offline Examinations', 'icon' => 'fas fa-fw fa-graduation-cap'],
            ['name' => 'Online Examinations', 'icon' => 'fas fa-fw fa-laptop'],
            ['name' => 'Study Center', 'icon' => 'fas fa-fw fa-book-reader'],
            ['name' => 'Human Resource', 'icon' => 'fas fa-fw fa-users-cog'],
            ['name' => 'Finance & Fees', 'icon' => 'fas fa-fw fa-wallet'],
            ['name' => 'Library', 'icon' => 'fas fa-fw fa-book-open'],
            ['name' => 'Inventory', 'icon' => 'fas fa-fw fa-warehouse'],
            ['name' => 'Transport', 'icon' => 'fas fa-fw fa-bus'],
            ['name' => 'Hostel', 'icon' => 'fas fa-fw fa-hotel'],
            ['name' => 'Communicate', 'icon' => 'fas fa-fw fa-bullhorn'],
            ['name' => 'Certificates', 'icon' => 'fas fa-fw fa-certificate'],
            ['name' => 'ID Cards', 'module_key' => 'id_cards', 'icon' => 'fas fa-fw fa-id-card'],
            ['name' => 'School Website', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-globe'],
            ['name' => 'Settings & Billing', 'icon' => 'fas fa-fw fa-cogs'],

            // Nested Groups
            ['name' => 'Exam Setup', 'icon' => 'fas fa-fw fa-cogs'],
            ['name' => 'Marksheet Generation', 'icon' => 'fas fa-fw fa-file-invoice'],
            ['name' => 'Uploaded Marksheets', 'icon' => 'fas fa-fw fa-cloud-upload-alt'],
            ['name' => 'Leave Management', 'icon' => 'fas fa-fw fa-plane-departure'],
            ['name' => 'Fees Management', 'icon' => 'fas fa-fw fa-money-bill-wave'],
            ['name' => 'Fees Setup', 'icon' => 'fas fa-fw fa-cogs'],
            ['name' => 'Accounts', 'icon' => 'fas fa-fw fa-calculator'],

            // Individual Items
            ['name' => 'Front Office Dashboard', 'route' => 'school.front-office.dashboard', 'icon' => 'fas fa-fw fa-desktop'],
            ['name' => 'Admission Enquiries', 'route' => 'school.front-office.admission-enquiries.index', 'icon' => 'fas fa-fw fa-user-tie'],
            ['name' => 'Visitor Book', 'route' => 'school.front-office.visitor-logs.index', 'icon' => 'fas fa-fw fa-book'],
            ['name' => 'Gate Passes', 'route' => 'school.front-office.gate-passes.index', 'icon' => 'fas fa-fw fa-door-open'],
            ['name' => 'Campus Workers', 'route' => 'school.front-office.campus-workers.index', 'icon' => 'fas fa-fw fa-hard-hat'],
            ['name' => 'Complaints', 'route' => 'school.front-office.complaints.index', 'icon' => 'fas fa-fw fa-exclamation-circle'],
            ['name' => 'Postal Records', 'route' => 'school.front-office.postal-records.index', 'icon' => 'fas fa-fw fa-mail-bulk'],
            ['name' => 'Student Admission', 'route' => 'school.students.create', 'icon' => 'fas fa-fw fa-user-plus'],
            ['name' => 'Student List', 'route' => 'school.students.index', 'icon' => 'fas fa-fw fa-users'],
            ['name' => 'Parents & Guardians', 'route' => 'school.parents.index', 'icon' => 'fas fa-fw fa-user-friends'],
            ['name' => 'Student Attendance', 'route' => 'school.student-attendance.index', 'icon' => 'fas fa-fw fa-calendar-check'],
            ['name' => 'Behavior Records', 'route' => 'school.student-behavior.index', 'icon' => 'fas fa-fw fa-address-book'],
            ['name' => 'Student Categories', 'route' => 'school.student-categories.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'TC & Exit', 'route' => 'school.student-exits.index', 'icon' => 'fas fa-fw fa-user-slash'],
            ['name' => 'Classes & Sections', 'route' => 'school.classes.index', 'icon' => 'fas fa-fw fa-chalkboard'],
            ['name' => 'Subjects', 'route' => 'school.subjects.index', 'icon' => 'fas fa-fw fa-book'],
            ['name' => 'Assign Subjects', 'route' => 'school.assign-subjects.index', 'icon' => 'fas fa-fw fa-link'],
            ['name' => 'Assign Class Teacher', 'route' => 'school.assign-class-teacher.index', 'icon' => 'fas fa-fw fa-chalkboard-teacher'],
            ['name' => 'Class Timetable', 'route' => 'school.timetable.index', 'icon' => 'fas fa-fw fa-table'],
            ['name' => 'Promote Students', 'route' => 'school.promote-students.index', 'icon' => 'fas fa-fw fa-angle-double-up'],
            ['name' => 'Exam Dashboard', 'route' => 'school.exams-dashboard.index', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Manage Offline Exams', 'route' => 'school.exams.index', 'icon' => 'fas fa-fw fa-list-alt'],
            ['name' => 'Exam Types', 'route' => 'school.exam-types.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Manage Grades', 'route' => 'school.grades.index', 'icon' => 'fas fa-fw fa-award'],
            ['name' => 'Cocurricular Areas', 'route' => 'school.cocurricular-areas.index', 'icon' => 'fas fa-fw fa-palette'],
            ['name' => 'Schedule & Marks Setup', 'route' => 'school.exam-schedule.index', 'icon' => 'fas fa-fw fa-calendar-alt'],
            ['name' => 'Enter Marks', 'route' => 'school.exam-marks.entry', 'icon' => 'fas fa-fw fa-edit'],
            ['name' => 'Cocurricular Grades', 'route' => 'school.cocurricular-grades.index', 'icon' => 'fas fa-fw fa-star'],
            ['name' => 'Teacher Remarks', 'route' => 'school.marksheet-remarks.index', 'icon' => 'fas fa-fw fa-comment-dots'],
            ['name' => 'Report Card Setups', 'route' => 'school.report-card-setups.index', 'icon' => 'fas fa-fw fa-tools'],
            ['name' => 'Generate Marksheet', 'route' => 'school.marksheet.index', 'icon' => 'fas fa-fw fa-print'],
            ['name' => 'Upload Marksheet', 'route' => 'school.marksheet.upload', 'icon' => 'fas fa-fw fa-file-upload'],
            ['name' => 'Manage Uploads', 'route' => 'school.marksheet.upload.list', 'icon' => 'fas fa-fw fa-tasks'],
            ['name' => 'Online Exam Dashboard', 'route' => 'school.online-exam.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Manage Online Exams', 'route' => 'school.online-exam.manage-exams.index', 'icon' => 'fas fa-fw fa-edit'],
            ['name' => 'Question Bank', 'route' => 'school.online-exam.question-bank.index', 'icon' => 'fas fa-fw fa-list-alt'],
            ['name' => 'Chapters & Topics', 'route' => 'school.online-exam.question-topics.index', 'icon' => 'fas fa-fw fa-sitemap'],
            ['name' => 'Manage Syllabus', 'route' => 'school.study-center.syllabus.index', 'icon' => 'fas fa-fw fa-sitemap'],
            ['name' => 'Manage Resources', 'route' => 'school.study-center.materials.index', 'icon' => 'fas fa-fw fa-folder'],
            ['name' => 'Homework & Assignments', 'route' => 'school.study-center.homework.index', 'icon' => 'fas fa-fw fa-edit'],
            // Live Classes — promoted to its own top-level MODULES group (gated by live_class).
            ['name' => 'Live Classes', 'route' => null, 'module_key' => 'live_class', 'icon' => 'fas fa-fw fa-video'],
            ['name' => 'Manage Live Classes', 'route' => 'school.study-center.live-classes.index', 'module_key' => 'live_class', 'icon' => 'fas fa-fw fa-chalkboard-teacher'],
            ['name' => 'Live Class Settings', 'route' => 'school.study-center.live-classes.settings', 'module_key' => 'live_class', 'icon' => 'fas fa-fw fa-cog'],
            ['name' => 'Dashboard', 'route' => 'school.study-center.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Staff Directory', 'route' => 'school.staff.index', 'icon' => 'fas fa-fw fa-id-card'],
            ['name' => 'Staff ID Card', 'route' => 'school.staff-id-card.index', 'icon' => 'fas fa-fw fa-id-badge'],
            ['name' => 'Staff Attendance', 'route' => 'school.staff-attendance.index', 'icon' => 'fas fa-fw fa-calendar-check'],
            ['name' => 'Payroll', 'route' => 'school.payroll.index', 'icon' => 'fas fa-fw fa-receipt'],
            ['name' => 'Set Salary', 'route' => 'school.staff-salary.index', 'icon' => 'fas fa-fw fa-money-check-alt'],
            ['name' => 'Departments', 'route' => 'school.departments.index', 'icon' => 'fas fa-fw fa-building'],
            ['name' => 'Designations', 'route' => 'school.designations.index', 'icon' => 'fas fa-fw fa-user-tag'],
            ['name' => 'Approve Leave Request', 'route' => 'school.approve-leave.index', 'icon' => 'fas fa-fw fa-check-circle'],
            ['name' => 'Apply Leave', 'route' => 'school.apply-leave.index', 'icon' => 'fas fa-fw fa-paper-plane'],
            ['name' => 'Leave Types', 'route' => 'school.leave-types.index', 'icon' => 'fas fa-fw fa-clipboard-list'],
            ['name' => 'Manage Staff Loans', 'route' => 'school.loans.index', 'icon' => 'fas fa-fw fa-piggy-bank'],
            ['name' => 'Collect Fees', 'route' => 'school.collect-fees.index', 'icon' => 'fas fa-fw fa-hand-holding-usd'],
            ['name' => 'Search Due Fees', 'route' => 'school.due-fees.index', 'icon' => 'fas fa-fw fa-file-invoice-dollar'],
            ['name' => 'Online Transactions', 'route' => 'school.online-payments.index', 'icon' => 'fas fa-fw fa-globe'],
            ['name' => 'Assign Fees', 'route' => 'school.assign-fees.index', 'icon' => 'fas fa-fw fa-user-tag'],
            ['name' => 'Fee Groups', 'route' => 'school.fee-groups.index', 'icon' => 'fas fa-fw fa-layer-group'],
            ['name' => 'Fees Discount', 'route' => 'school.fee-discounts.index', 'icon' => 'fas fa-fw fa-percent'],
            ['name' => 'Fee Types', 'route' => 'school.fee-types.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Income', 'route' => 'school.accounts.incomes.index', 'icon' => 'fas fa-fw fa-arrow-down'],
            ['name' => 'Income Heads', 'route' => 'school.accounts.income-heads.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Expense', 'route' => 'school.accounts.expenses.index', 'icon' => 'fas fa-fw fa-arrow-up'],
            ['name' => 'Expense Heads', 'route' => 'school.accounts.expense-heads.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Issue/Return Book', 'route' => 'school.library.issue-return.index', 'icon' => 'fas fa-fw fa-exchange-alt'],
            ['name' => 'Library Dashboard', 'route' => 'school.library.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Manage Books', 'route' => 'school.library.books.index', 'icon' => 'fas fa-fw fa-book'],
            ['name' => 'Book Categories', 'route' => 'school.library.categories.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Issue Item', 'route' => 'school.inventory.issues.index', 'icon' => 'fas fa-fw fa-share-square'],
            ['name' => 'Add Stock', 'route' => 'school.inventory.stock.create', 'icon' => 'fas fa-fw fa-plus-square'],
            ['name' => 'Item List', 'route' => 'school.inventory.items.index', 'icon' => 'fas fa-fw fa-boxes'],
            ['name' => 'Item Categories', 'route' => 'school.inventory.categories.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Suppliers', 'route' => 'school.inventory.suppliers.index', 'icon' => 'fas fa-fw fa-truck'],

            // Asset Management group + items
            ['name' => 'Asset Management', 'icon' => 'fas fa-fw fa-cubes'],
            ['name' => 'Asset Dashboard', 'route' => 'school.assets.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Asset Register', 'route' => 'school.assets.assets.index', 'icon' => 'fas fa-fw fa-cubes'],
            ['name' => 'Asset Categories', 'route' => 'school.assets.categories.index', 'icon' => 'fas fa-fw fa-tags'],
            ['name' => 'Asset Assignments', 'route' => 'school.assets.assignments.index', 'icon' => 'fas fa-fw fa-people-carry'],
            ['name' => 'Asset Depreciation', 'route' => 'school.assets.depreciation.index', 'icon' => 'fas fa-fw fa-chart-line'],
            ['name' => 'Asset Maintenance', 'route' => 'school.assets.maintenance.index', 'icon' => 'fas fa-fw fa-tools'],
            ['name' => 'Asset Disposals', 'route' => 'school.assets.disposals.index', 'icon' => 'fas fa-fw fa-recycle'],
            ['name' => 'Asset Audits', 'route' => 'school.assets.audits.index', 'icon' => 'fas fa-fw fa-clipboard-check'],
            ['name' => 'Asset Reports', 'route' => 'school.assets.reports.index', 'icon' => 'fas fa-fw fa-chart-bar'],

            ['name' => 'Manage Vehicles', 'route' => 'school.transport.vehicles.index', 'icon' => 'fas fa-fw fa-truck'],
            ['name' => 'Manage Routes', 'route' => 'school.transport.routes.index', 'icon' => 'fas fa-fw fa-road'],
            ['name' => 'Live Vehicle Tracking', 'route' => 'school.transport.tracking.index', 'icon' => 'fas fa-fw fa-map-marked-alt'],
            ['name' => 'Hostel Dashboard', 'route' => 'school.hostel.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Student Allocation', 'route' => 'school.hostel.allocations.index', 'icon' => 'fas fa-fw fa-users'],
            ['name' => 'Manage Rooms', 'route' => 'school.hostel.rooms.index', 'icon' => 'fas fa-fw fa-door-open'],
            ['name' => 'Room Types', 'route' => 'school.hostel.room-types.index', 'icon' => 'fas fa-fw fa-bed'],
            ['name' => 'Manage Hostels', 'route' => 'school.hostel.hostels.index', 'icon' => 'fas fa-fw fa-building'],
            ['name' => 'Notice Board', 'route' => 'school.notices.index', 'icon' => 'fas fa-fw fa-clipboard-list'],
            ['name' => 'Events & Holidays', 'route' => 'school.events.index', 'icon' => 'fas fa-fw fa-calendar-star'],
            ['name' => 'Certificate Templates', 'route' => 'school.certificate-templates.index', 'icon' => 'fas fa-fw fa-file-alt'],
            ['name' => 'Certificates & Documents', 'route' => 'school.generate-document.index', 'icon' => 'fas fa-fw fa-print'],
            ['name' => 'Student ID Cards', 'route' => 'school.id-cards.students', 'module_key' => 'id_cards', 'icon' => 'fas fa-fw fa-user-graduate'],
            ['name' => 'Staff ID Cards', 'route' => 'school.id-cards.staff', 'module_key' => 'id_cards', 'icon' => 'fas fa-fw fa-id-badge'],
            ['name' => 'Card Designs', 'route' => 'school.id-cards.designs', 'module_key' => 'id_cards', 'icon' => 'fas fa-fw fa-palette'],
            // School Website — the public site builder. Its own group rather
            // than a Settings child: it is a standalone, separately-sold product.
            ['name' => 'Website Overview', 'route' => 'school.website.dashboard', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Pages', 'route' => 'school.website.pages.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-file-alt'],
            ['name' => 'Hero Slides', 'route' => 'school.website.slides.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-images'],
            ['name' => 'Facilities', 'route' => 'school.website.facilities.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-swimmer'],
            ['name' => 'Testimonials', 'route' => 'school.website.testimonials.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-quote-left'],
            ['name' => 'Navigation Menu', 'route' => 'school.website.nav.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-bars'],
            ['name' => 'CBSE Disclosure', 'route' => 'school.website.disclosure.edit', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-clipboard-check'],
            ['name' => 'Website Templates', 'route' => 'school.website.templates.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-magic'],
            ['name' => 'Design & Settings', 'route' => 'school.website.settings.edit', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-paint-brush'],
            ['name' => 'Website (Full HTML)', 'route' => 'school.landing-page.index', 'module_key' => 'website', 'icon' => 'fas fa-fw fa-code'],

            // Sibling of Settings & Billing, not a child: backups are what a
            // school reaches for on their worst day, not a preference.
            ['name' => 'Backup Management', 'route' => 'school.backups.index', 'icon' => 'fas fa-fw fa-hdd'],

            ['name' => 'School Settings', 'route' => 'school.settings.index', 'icon' => 'fas fa-fw fa-cogs'],
            ['name' => 'Custom Fields', 'route' => 'school.custom-fields.index', 'icon' => 'fas fa-fw fa-plus-square'],
            ['name' => 'Roles & Permissions', 'route' => 'school.roles.index', 'icon' => 'fas fa-fw fa-user-shield'],
            ['name' => 'Payment Gateway', 'route' => 'school.gateways.index', 'icon' => 'fas fa-fw fa-credit-card'],
            ['name' => 'Subscription', 'route' => 'school.subscription.index', 'icon' => 'fas fa-fw fa-rocket'],

            // CBC Academics
            ['name' => 'CBC Academics', 'icon' => 'fas fa-fw fa-cubes'],
            ['name' => 'CBC Dashboard', 'route' => 'school.cbc.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
            ['name' => 'Strands & Outcomes', 'route' => 'school.cbc.strands.index', 'icon' => 'fas fa-fw fa-stream'],
            ['name' => 'CBC Assessments', 'route' => 'school.cbc.assessments.index', 'icon' => 'fas fa-fw fa-tasks'],
            ['name' => 'Core Competencies', 'route' => 'school.cbc.competencies.index', 'icon' => 'fas fa-fw fa-star'],
            ['name' => 'Pathways & Tracks', 'route' => 'school.cbc.pathways.index', 'icon' => 'fas fa-fw fa-route'],
            ['name' => 'CBC Reports', 'route' => 'school.cbc.cbcreports.index', 'icon' => 'fas fa-fw fa-file-pdf'],
        ];
    }

    /**
     * Returns the default nested structure for the 'school_admin' role.
     * Note: The keys of this array MUST match the 'name' in the palette data.
     */
    private function getAdminMenuData(): array
    {
        return [
            'MANAGEMENT' => ['items' => [
                // Above Front Office deliberately: the public site is the top of
                // the funnel (website → enquiry → admission), and it is the first
                // thing a prospect looks for in the sidebar.
                'School Website' => ['items' => ['Website Overview' => [], 'Pages' => [], 'Hero Slides' => [], 'Facilities' => [], 'Testimonials' => [], 'Navigation Menu' => [], 'CBSE Disclosure' => [], 'Website Templates' => [], 'Design & Settings' => [], 'Website (Full HTML)' => []]],
                'Front Office' => ['items' => ['Front Office Dashboard' => [], 'Admission Enquiries' => [], 'Visitor Book' => [], 'Gate Passes' => [], 'Campus Workers' => [], 'Complaints' => [], 'Postal Records' => []]],
                'Student Information' => ['items' => ['Student Admission' => [], 'Student List' => [], 'Parents & Guardians' => [], 'Student Attendance' => [], 'Behavior Records' => [], 'Student Categories' => [], 'Disabled Students' => []]],
                'Academics' => ['items' => ['Classes & Sections' => [], 'Subjects' => [], 'Assign Subjects' => [], 'Assign Class Teacher' => [], 'Class Timetable' => [], 'Promote Students' => []]],
                'Offline Examinations' => ['items' => ['Exam Dashboard' => [], 'Exam Setup' => ['items' => ['Manage Offline Exams' => [], 'Exam Types' => [], 'Manage Grades' => [], 'Cocurricular Areas' => []]], 'Schedule & Marks Setup' => [], 'Enter Marks' => [], 'Cocurricular Grades' => [], 'Teacher Remarks' => [], 'Marksheet Generation' => ['items' => ['Report Card Setups' => [], 'Generate Marksheet' => []]], 'Uploaded Marksheets' => ['items' => ['Upload Marksheet' => [], 'Manage Uploads' => []]]]],
                'Online Examinations' => ['items' => ['Online Exam Dashboard' => [], 'Manage Online Exams' => [], 'Question Bank' => []]],
                'Study Center' => ['items' => ['Dashboard' => [], 'Manage Syllabus' => [], 'Manage Resources' => [], 'Homework & Assignments' => []]],
                'Human Resource' => ['items' => ['Staff Directory' => [], 'Staff Attendance' => [], 'Payroll' => [], 'Set Salary' => [], 'Staff ID Card' => [], 'Departments' => [], 'Designations' => [], 'Leave Management' => ['items' => ['Approve Leave Request' => [], 'Apply Leave' => [], 'Leave Types' => []]], 'Manage Staff Loans' => []]],
                'Finance & Fees' => ['items' => ['Fees Management' => ['items' => ['Collect Fees' => [], 'Search Due Fees' => [], 'Online Transactions' => []]], 'Fees Setup' => ['items' => ['Assign Fees' => [], 'Fee Groups' => [], 'Fees Discount' => [], 'Fee Types' => []]], 'Accounts' => ['items' => ['Income' => [], 'Income Heads' => [], 'Expense' => [], 'Expense Heads' => []]]]],
            ]],
            'MODULES' => ['items' => [
                'Live Classes' => ['items' => ['Manage Live Classes' => [], 'Live Class Settings' => []]],
                'Library' => ['items' => ['Library Dashboard' => [], 'Issue/Return Book' => [], 'Manage Books' => [], 'Book Categories' => []]],
                'Inventory' => ['items' => ['Issue Item' => [], 'Add Stock' => [], 'Item List' => [], 'Item Categories' => [], 'Suppliers' => []]],
                'Asset Management' => ['items' => ['Asset Dashboard' => [], 'Asset Register' => [], 'Asset Categories' => [], 'Asset Assignments' => [], 'Asset Depreciation' => [], 'Asset Maintenance' => [], 'Asset Disposals' => [], 'Asset Audits' => [], 'Asset Reports' => []]],
                'Transport' => ['items' => ['Manage Vehicles' => [], 'Manage Routes' => [], 'Live Vehicle Tracking' => []]],
                'Hostel' => ['items' => ['Hostel Dashboard' => [], 'Student Allocation' => [], 'Manage Rooms' => [], 'Room Types' => [], 'Manage Hostels' => []]],
                'CBC Academics' => ['items' => ['CBC Dashboard' => [], 'Strands & Outcomes' => [], 'CBC Assessments' => [], 'Core Competencies' => [], 'Pathways & Tracks' => [], 'CBC Reports' => []]],
            ]],
            'SYSTEM' => ['items' => [
                'Communicate' => ['items' => ['Notice Board' => [], 'Events & Holidays' => []]],
                'Certificates' => ['items' => ['Certificate Templates' => [], 'Certificates & Documents' => []]],
                // Directly below Certificates: same engine, same template library.
                'ID Cards' => ['items' => ['Student ID Cards' => [], 'Staff ID Cards' => [], 'Card Designs' => []]],
                'Settings & Billing' => ['items' => ['School Settings' => [], 'Custom Fields' => [], 'Roles & Permissions' => [], 'Payment Gateway' => [], 'Subscription' => []]],
                'Backup Management' => [],
            ]],
        ];
    }
}
