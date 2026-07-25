<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $mapping = [
            'student_info' => [
                'Student Information',
                'Students',
                'Bulk Student Upload',
                'Student Categories',
                'Student Houses',
                'STUDENT INFORMATION',
                'Parents',
                'Disable Student',
                'Disabled Students',
                'Student Attendance',
                'Attendance Percentage Report',
                'Student List Report',
                'Behavior Records',
                'Student Behavior',
            ],
            'academics' => [
                'Academics',
                'ACADEMICS',
                'Subjects',
                'Classes',
                'Sections',
                'Academic Sessions',
                'Assign Subjects',
                'Assign Class Teacher',
                'Class Timetable',
                'Promote Students',
                'Time Slots',
                'Syllabus',
                'Study Materials',
            ],
            'fees' => [
                'Fees Collection',
                'FEES MANAGEMENT',
                'Collect Fees',
                'Assign Fees',
                'Fee Types',
                'Fee Groups',
                'Fee Discounts',
                'Online Payments',
                'Due Fees',
                'Transaction History',
                'Fees Carry Forward',
                'Daily Collection Report',
                'Fee Type Collection Report',
                'Fee Dues Report',
                'Class Wise Collection Report',
            ],
            'hr' => [
                'Human Resource',
                'HUMAN RESOURCE',
                'Staff Directory',
                'Departments',
                'Designations',
                'Staff Attendance',
                'Leave Types',
                'Apply Leave',
                'Approve Leave Request',
                'Payroll',
                'Staff Salary',
                'Staff List Report',
                'Staff Attendance Summary',
            ],
            'communication' => [
                'Communicate',
                'COMMUNICATIONS',
                'Notice Board',
                'Events',
                'Compose Broadcast',
                'Broadcast History',
            ],
            'exams' => [
                'Examinations',
                'EXAMINATIONS',
                'Exams',
                'Exam Types',
                'Exam Schedule',
                'Exam Marks',
                'Mark Sheet',
                'Grades',
                'Cocurricular Areas',
                'Cocurricular Grades',
                'Report Card Setup',
                'Uploaded Marksheets',
                'Exam Marks Report',
                'Student Progress Report',
                'Class Performance Summary',
            ],
            'library' => [
                'Library Management',
                'LIBRARY',
                'Book Categories',
                'Books',
                'Issue/Return',
                'Book Issue Report',
            ],
            'transport' => [
                'Transport',
                'TRANSPORT',
                'Vehicles',
                'Routes',
                'Route Stops',
                'Assign Transport',
                'Vehicle Tracking',
                'Student Transport Report',
            ],
            'hostel' => [
                'Hostel',
                'HOSTEL',
                'Hostels',
                'Room Types',
                'Hostel Rooms',
                'Allocations',
                'Hostel Occupancy Report',
            ],
            'inventory' => [
                'Inventory',
                'INVENTORY',
                'Suppliers',
                'Item Categories',
                'Items',
                'Add Stock',
                'Issue Item',
                'Inventory Stock Report',
            ],
            'study_center' => [
                'Study Center',
                'STUDY CENTER',
                'Live Classes',
                'Homework',
                'Evaluate Homework',
            ],
            'online_exam' => [
                'Online Exam',
                'ONLINE EXAMINATIONS',
                'Question Bank',
                'Manage Exams',
                'Manage Online Exams',
            ],
            'front_office' => [
                'Front Office',
                'FRONT OFFICE',
                'Admission Enquiry',
                'Visitor Log',
                'Complaints',
                'Postal Records',
            ],
            'accounts' => [
                'Accounts',
                'ACCOUNTS',
                'Income',
                'Expense',
                'Income Heads',
                'Expense Heads',
                'Income Report',
                'Expense Report',
                'Income vs Expense',
                'Daily Financial Report',
            ],
            'biometric' => [
                'Biometric Devices',
                'Attendance Logs',
                'System Logs',
                'Device Control Panel',
            ],
            'knowledge_base' => [
                'Knowledge Base',
                'KNOWLEDGE BASE',
                'KB Categories',
                'KB Articles',
                'Chatbot Settings',
            ],
        ];

        foreach ($mapping as $key => $names) {
            \Illuminate\Support\Facades\DB::table('master_menu_items')
                ->whereIn('name', $names)
                ->update(['module_key' => $key]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('master_menu_items')->update(['module_key' => null]);
    }
};
