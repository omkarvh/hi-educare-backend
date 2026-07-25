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

            // Student Management
            'student.admission.create', 'student.list.view', 'student.profile.view', 'student.profile.edit', 'student.profile.delete',
            'student.attendance.view', 'student.attendance.manage',
            'student.category.manage', 'student.disable.manage', 'student.behavior.manage',

            // Academics
            'academics.dashboard.view', 'academics.session.manage', 'academics.class.manage', 'academics.section.manage', 'academics.subject.manage',
            'academics.assign_subject.manage', 'academics.assign_teacher.manage', 'academics.timetable.manage', 'academics.promote.manage',

            // Examinations
            'exam.dashboard.view',      // Offline exam dashboard & guide
            'exam.setup.manage',        // For Exam, Types, Grades, Cocurricular
            'exam.schedule.manage',
            'exam.marks.entry',
            'exam.marksheet.generate',
            'exam.marksheet.upload',
            'exam.online_exam.manage',
            // =========================================================================
            // NEW PERMISSION ADDED HERE
            // =========================================================================
            'exam.online_exam.settings', 

            // Study Center
            'study.syllabus.manage', 'study.material.manage', 'study.homework.manage', 'study.live_class.manage',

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
            // Inventory (granular — 'inventory.manage' kept for backward compatibility & reports)
            'inventory.dashboard.view', 'inventory.items.manage', 'inventory.stock.manage',
            'inventory.issues.manage', 'inventory.suppliers.manage', 'inventory.sales.manage',
            'inventory.purchase.manage', 'inventory.purchase.approve', 'inventory.reports.view',

            // Communicate
            'communicate.notice.manage', 'communicate.event.manage',

            // Certificates
            'certificates.template.manage', 'certificates.generate.manage',

            // Settings & System
            'settings.school.manage', 'settings.roles.manage', 'settings.gateway.manage', 'subscription.manage',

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
            'academics.dashboard.view', 'academics.timetable.manage',
            'exam.dashboard.view',
            'exam.marks.entry', 'exam.marksheet.generate',
            'exam.online_exam.manage', // Teachers can manage their own online exams
            'study.syllabus.manage', 'study.material.manage', 'study.homework.manage', 'study.live_class.manage',
            'communicate.notice.manage', 'communicate.event.manage',
            'hr.leave.apply',
            'cbc.assessment.manage', 'cbc.competency.manage', 'cbc.report.view',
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

        // RECEPTIONIST
        $receptionistRole = Role::firstOrCreate(['name' => 'receptionist']);
        $receptionistRole->givePermissionTo(['frontoffice.dashboard.view', 'frontoffice.enquiry.manage', 'frontoffice.visitor.manage', 'frontoffice.complaint.manage', 'frontoffice.postal.manage', 'hr.leave.apply']);
    }
}