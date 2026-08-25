<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- DEFINE ALL PERMISSIONS ---
        $permissions = [
            // Front Office
            'frontoffice.dashboard.view', 'frontoffice.enquiry.manage', 'frontoffice.visitor.manage', 'frontoffice.complaint.manage', 'frontoffice.postal.manage',
            // Gate Pass — `request` is teacher-facing and own-class scoped in the controller;
            // `verify` is the gate itself and grants nothing else.
            'frontoffice.gatepass.view', 'frontoffice.gatepass.request', 'frontoffice.gatepass.manage',
            'frontoffice.gatepass.approve', 'frontoffice.gatepass.verify', 'frontoffice.gatepass.report',
            // Campus Workers — contract/third-party people. No `verify` permission: the
            // gate reuses frontoffice.gatepass.verify so the guard scans one screen.
            'frontoffice.worker.view', 'frontoffice.worker.manage',

            // Lead Management (lead.convert is isolated — creates a real Student + parent login)
            'lead.pipeline.view', 'lead.enquiry.manage', 'lead.convert', 'lead.settings.manage', 'lead.report.view', 'lead.ai.use',

            // Student Management
            'student.admission.create', 'student.list.view', 'student.profile.view', 'student.profile.edit', 'student.profile.delete',
            'student.attendance.view', 'student.attendance.manage',
            'student.category.manage', 'student.disable.manage', 'student.behavior.manage',
            'student.exit.manage', // record/cancel a permanent exit (stronger than a temporary hold)

            // Academics
            'academics.dashboard.view', 'academics.session.manage', 'academics.class.manage', 'academics.section.manage', 'academics.subject.manage',
            'academics.assign_subject.manage', 'academics.assign_teacher.manage', 'academics.promote.manage',
            // Timetable split into three tiers: view (read-only surfaces, teachers),
            // manage (edit the class grid, admin/coordinator), setup (period sets/shifts,
            // periods, load rules, substitutions — admin-only structural config).
            'academics.timetable.view', 'academics.timetable.manage', 'academics.timetable.setup',
            'academics.session.switch', // topbar session-context switcher (feature-flagged)

            // Examinations
            'exam.dashboard.view',      // Offline exam dashboard & guide
            'exam.setup.manage',        // For Exam, Types, Grades, Cocurricular
            'exam.schedule.manage',
            'exam.marks.entry',
            'exam.marksheet.generate',
            'exam.marksheet.upload',
            'exam.online_exam.manage',
            // Release / lock layer (admit card & result control)
            'exam.admit_card.manage', 'exam.admit_card.override',
            'exam.result.publish', 'exam.result.public', 'exam.marks.lock',
            // =========================================================================
            // NEW PERMISSION ADDED HERE
            // =========================================================================
            'exam.online_exam.settings', 

            // Study Center
            'study.syllabus.manage', 'study.material.manage', 'study.homework.manage', 'study.live_class.manage',

            // Live Classes (own module — granular; 'study.live_class.manage' kept as legacy alias)
            'live_class.view', 'live_class.manage_own', 'live_class.manage_all', 'live_class.settings', 'live_class.reports',

            // Human Resources
            'hr.dashboard.view',
            'hr.staff.view', 'hr.staff.manage', 'hr.promotion.manage',
            'hr.appraisal.manage', 'hr.appraisal.review', 'hr.appraisal.view',
            'hr.staff_attendance.view', 'hr.staff_attendance.manage',
            'hr.payroll.manage', 'hr.leave.approve', 'hr.leave.apply',

            // Finance & Fees
            'fees.dashboard.view', 'fees.collection.manage', 'fees.setup.manage', 'fees.assign.manage', 'fees.due.view',
            'accounts.income.manage', 'accounts.expense.manage',

            // Library & Hostel
            'library.manage', 'hostel.manage',

            // Transport & Inventory
            'transport.manage', 'inventory.manage',
            // Driver credentials — separate from transport.manage so issuing and
            // revoking bus sign-ins can be given to the transport office alone.
            'transport.drivers.manage',
            // Inventory (granular — 'inventory.manage' kept for backward compatibility & reports)
            'inventory.dashboard.view', 'inventory.items.manage', 'inventory.stock.manage',
            'inventory.issues.manage', 'inventory.suppliers.manage', 'inventory.sales.manage',
            'inventory.purchase.manage', 'inventory.purchase.approve', 'inventory.reports.view',

            // Asset Management (granular — 'asset.manage' kept as a broad/back-compat alias)
            'asset.manage',
            'asset.dashboard.view', 'asset.assets.manage', 'asset.assignments.manage',
            'asset.maintenance.manage', 'asset.depreciation.manage', 'asset.disposal.manage',
            'asset.disposal.approve', 'asset.audit.manage', 'asset.reports.view',

            // Communicate
            'communicate.notice.manage', 'communicate.event.manage',

            // Certificates
            'certificates.template.manage', 'certificates.generate.manage',

            // Settings & System
            'settings.school.manage', 'settings.roles.manage', 'settings.gateway.manage', 'subscription.manage',

            // Backups — gates school.backups.*, which had no seeder entry at all
            // (the permission existed only in hand-edited databases).
            'system.backup.manage',

            // School Website — its own permission so a content/PR person can be
            // given the public site WITHOUT settings.school.manage (which also
            // unlocks payment gateway keys, SMTP credentials and Telegram tokens).
            'website.manage',

            // CBC Academics
            'cbc.strand.manage', 'cbc.assessment.manage', 'cbc.competency.manage',
            'cbc.pathway.manage', 'cbc.report.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
        
        // --- CREATE ROLES AND ASSIGN DEFAULT PERMISSIONS ---
        
        // SCHOOL ADMIN (Gets all permissions)
        $adminRole = Role::firstOrCreate(['name' => 'school_admin']);
        $adminRole->givePermissionTo(Permission::all());

        // TEACHER
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $teacherRole->givePermissionTo([
            'student.list.view', 'student.profile.view', 'student.attendance.view', 'student.attendance.manage',
            'academics.dashboard.view', 'academics.timetable.view', // teachers see timetables, cannot edit or configure shifts
            'exam.dashboard.view',
            'exam.marks.entry', 'exam.marksheet.generate',
            'exam.online_exam.manage', // Teachers can manage their own online exams
            'study.syllabus.manage', 'study.material.manage', 'study.homework.manage', 'study.live_class.manage',
            'live_class.view', 'live_class.manage_own', 'live_class.reports', // teachers manage their own classes
            'communicate.notice.manage', 'communicate.event.manage',
            'hr.leave.apply',
            'cbc.assessment.manage', 'cbc.competency.manage', 'cbc.report.view',
            // May raise a gate pass request for their own class only — never approve or issue.
            'frontoffice.gatepass.view', 'frontoffice.gatepass.request',
        ]);
        
        // ACCOUNTANT
        $accountantRole = Role::firstOrCreate(['name' => 'accountant']);
        $accountantRole->givePermissionTo([
            'fees.dashboard.view', 'fees.collection.manage', 'fees.setup.manage', 'fees.assign.manage', 'fees.due.view',
            'accounts.income.manage', 'accounts.expense.manage',
            'hr.leave.apply',
        ]);

        // LIBRARIAN
        $librarianRole = Role::firstOrCreate(['name' => 'librarian']);
        $librarianRole->givePermissionTo(['library.manage', 'hr.leave.apply']);

        // RECEPTIONIST — front office + the lead funnel (no convert / no settings)
        $receptionistRole = Role::firstOrCreate(['name' => 'receptionist']);
        $receptionistRole->givePermissionTo([
            'frontoffice.dashboard.view', 'frontoffice.enquiry.manage', 'frontoffice.visitor.manage', 'frontoffice.complaint.manage', 'frontoffice.postal.manage',
            'frontoffice.gatepass.view', 'frontoffice.gatepass.request', 'frontoffice.gatepass.manage',
            'frontoffice.gatepass.approve', 'frontoffice.gatepass.verify',
            'frontoffice.worker.view', 'frontoffice.worker.manage',
            'lead.pipeline.view', 'lead.enquiry.manage', 'lead.report.view',
            'hr.leave.apply',
        ]);

        // SECURITY / GATE — the guard at the gate. Scans passes out and back in, and can
        // see nothing else in the system. Deliberately not given `manage` or `approve`:
        // the gate verifies an authorisation, it never issues one.
        $securityRole = Role::firstOrCreate(['name' => 'security']);
        $securityRole->givePermissionTo([
            'frontoffice.gatepass.view', 'frontoffice.gatepass.verify',
            // Read-only: the gate needs to look a worker up, never to register one.
            'frontoffice.worker.view',
            'hr.leave.apply',
        ]);

        // LEAD COUNSELLOR — works the admission funnel; no convert, no settings
        $leadCounsellorRole = Role::firstOrCreate(['name' => 'lead_counsellor']);
        $leadCounsellorRole->givePermissionTo([
            'lead.pipeline.view', 'lead.enquiry.manage', 'lead.report.view',
            'hr.leave.apply',
        ]);
    }
}