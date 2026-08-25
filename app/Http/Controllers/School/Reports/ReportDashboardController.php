<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\Income;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\CarbonPeriod;

class ReportDashboardController extends Controller
{
    public function index()
    {
        try {
            $reportTabs = $this->buildReportQuickActions();
            return view('school.reports.index', compact('reportTabs'));
        } catch (\Exception $e) {
            Log::error('Report Dashboard: Failed to load dashboard.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to load the report dashboard. Please try again.');
        }
    }

    /**
     * Build the quick report links based on user permissions.
     * THIS METHOD IS NOW UPDATED TO INCLUDE ALL REPORTS.
     */
    private function buildReportQuickActions()
    {
        $user = auth()->user();
        $reportTabs = [];

        $allReports = [

            'Finance' => [
                ['route' => 'school.reports.finance.daily-collection', 'icon' => 'fas fa-calendar-day', 'text' => 'Daily Collection', 'desc' => 'View total daily fee collections with payment modes.', 'can' => 'reports.view.finance', 'color' => 'bg-olive'],
                ['route' => 'school.reports.finance.fee-type-collection', 'icon' => 'fas fa-tags', 'text' => 'Fee Type Collection', 'desc' => 'Breakdown of collected fees by specific fee types.', 'can' => 'reports.view.finance', 'color' => 'bg-purple'],
                ['route' => 'school.reports.finance.class-wise-collection', 'icon' => 'fas fa-chalkboard', 'text' => 'Class Wise Collection', 'desc' => 'Fee collection summaries grouped by classes.', 'can' => 'reports.view.finance', 'color' => 'bg-teal'],
                ['route' => 'school.reports.finance.fee-dues', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Fee Dues Report', 'desc' => 'Detailed list of pending fee dues for students.', 'can' => 'reports.view.finance', 'color' => 'bg-warning'],
                ['route' => 'school.reports.finance.defaulters-list', 'icon' => 'fas fa-user-times', 'text' => 'Defaulters List', 'desc' => 'Identify students with long-standing pending dues.', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.student-fee-ledger', 'icon' => 'fas fa-book', 'text' => 'Student Ledger', 'desc' => 'Comprehensive fee transaction history for individual students.', 'can' => 'reports.view.finance', 'color' => 'bg-info'],
                ['route' => 'school.reports.finance.income-report', 'icon' => 'fas fa-arrow-down', 'text' => 'Income Report', 'desc' => 'Track all other sources of income and revenue.', 'can' => 'reports.view.finance', 'color' => 'bg-success'],
                ['route' => 'school.reports.finance.expense-report', 'icon' => 'fas fa-arrow-up', 'text' => 'Expense Report', 'desc' => 'Track all school expenditures and financial outflows.', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.income-vs-expense', 'icon' => 'fas fa-balance-scale', 'text' => 'Income vs. Expense', 'desc' => 'Compare total income against total expenses over time.', 'can' => 'reports.view.finance', 'color' => 'bg-primary'],
                ['route' => 'school.reports.finance.payroll-report', 'icon' => 'fas fa-receipt', 'text' => 'Payroll Report', 'desc' => 'View total salary disbursements and payroll records.', 'can' => 'reports.view.finance', 'color' => 'bg-indigo'],
                ['route' => 'school.reports.finance.monthly-financial-summary', 'icon' => 'fas fa-calendar-alt', 'text' => 'Monthly Summary', 'desc' => 'A consolidated month-end financial overview.', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-navy'],
                ['route' => 'school.reports.finance.cancelled-receipts-report', 'icon' => 'fas fa-trash-alt', 'text' => 'Cancelled Receipts', 'desc' => 'Audit log of fee receipts that were subsequently cancelled.', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.concession-report', 'icon' => 'fas fa-percentage', 'text' => 'Concession Report', 'desc' => 'Head-wise list of fee discounts and concessions granted.', 'can' => 'reports.view.finance', 'color' => 'bg-success'],
                ['route' => 'school.reports.finance.head-wise-fee-report', 'icon' => 'fas fa-coins', 'text' => 'Head-wise Fee Report', 'desc' => 'Macro snapshot of dues, concessions, and collection per fee head.', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-indigo'],
                ['route' => 'school.reports.finance.fees-analysis', 'icon' => 'fas fa-file-excel', 'text' => 'Fees Analysis', 'desc' => 'Dynamic excel-like report of student payments grouped by Month or Fee Heads.', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-teal'],
            ],
            'Academics' => [
                ['route' => 'school.reports.academics.exam-marks-report', 'icon' => 'fas fa-file-signature', 'text' => 'Exam Marks', 'desc' => 'Subject-wise marks and grades across different examinations.', 'can' => 'reports.view.academics', 'color' => 'bg-primary'],
                ['route' => 'school.reports.academics.student-progress-report', 'icon' => 'fas fa-chart-line', 'text' => 'Student Progress', 'desc' => 'Track individual student performance across multiple terms.', 'can' => 'reports.view.academics', 'color' => 'bg-teal'],
                ['route' => 'school.reports.academics.class-performance-summary', 'icon' => 'fas fa-award', 'text' => 'Class Performance', 'desc' => 'Aggregate performance and statistics for an entire class.', 'can' => 'reports.view.academics', 'color' => 'bg-success'],
                ['route' => 'school.reports.academics.consolidated-class-performance', 'icon' => 'fas fa-layer-group', 'text' => 'Consolidated Performance', 'desc' => 'School-wide academic standing and comparative analytics.', 'can' => 'reports.view.academics', 'color' => 'bg-fuchsia'],
                ['route' => 'school.cbc.cbcreports.index', 'icon' => 'fas fa-medal', 'text' => 'CBC Assessment Report', 'desc' => 'Generate and download Competency Based Curriculum (CBC) reports.', 'can' => 'cbc.report.view', 'color' => 'bg-gradient-success'],
            ],
            'Student Info' => [
                ['route' => 'school.reports.student-info.student-list-report', 'icon' => 'fas fa-users', 'text' => 'Student List Report', 'desc' => 'Comprehensive list of students with advanced filtering.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
                ['route' => 'school.reports.student-info.attendance-percentage-report', 'icon' => 'fas fa-chart-pie', 'text' => 'Attendance Percentage', 'desc' => 'Monthly attendance percentage per student.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
                ['route' => 'school.reports.student-info.admission_report', 'icon' => 'fas fa-user-plus', 'text' => 'Admission Report', 'desc' => 'Track new student enrollments over any period.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
                ['route' => 'school.reports.student-info.total-strength-report', 'icon' => 'fas fa-chart-bar', 'text' => 'Total Strength Report', 'desc' => 'Live class-wise snapshot of boys, girls, and categories.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
                ['route' => 'school.reports.student-info.age-wise-summary-report', 'icon' => 'fas fa-birthday-cake', 'text' => 'Age Wise Summary', 'desc' => 'Class-wise cross-tab of student ages split by gender, as on any date.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
                ['route' => 'school.reports.student-info.sibling-report', 'icon' => 'fas fa-user-friends', 'text' => 'Sibling Report', 'desc' => 'Identify sibling groups based on family contact details.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-info'],
            ],
            'HR' => [
                ['route' => 'school.reports.hr.staff-list-report', 'icon' => 'fas fa-id-card', 'text' => 'Staff List', 'desc' => 'Directory of all employees, teachers, and administrators.', 'can' => 'reports.view.hr', 'color' => 'bg-navy'],
                ['route' => 'school.reports.hr.staff-attendance-summary', 'icon' => 'fas fa-calendar-alt', 'text' => 'Staff Attendance Summary', 'desc' => 'Monthly attendance records and leave tracking for staff.', 'can' => 'reports.view.hr', 'color' => 'bg-lightblue'],
                ['route' => 'school.reports.hr.staff-loans-report', 'icon' => 'fas fa-hand-holding-usd', 'text' => 'Employee Loans Report', 'desc' => 'Track active employee loan amounts, EMIs, and paid balances.', 'can' => 'reports.view.hr', 'color' => 'bg-success'],
                ['route' => 'school.reports.hr.statutory-compliance', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Statutory Compliance Report', 'desc' => 'Deductions for PF, ESI, PT, and TDS with EPFO ECR & ESIC returns.', 'can' => 'reports.view.hr', 'color' => 'bg-danger'],
                ['route' => 'school.reports.hr.leave-balance', 'icon' => 'fas fa-plane-departure', 'text' => 'Leave Balance Report', 'desc' => 'Comprehensive audit of staff leave types, allocations, and availed days.', 'can' => 'reports.view.hr', 'color' => 'bg-warning'],
            ],

            'Attendance' => [
                ['route' => 'school.reports.attendance.student', 'icon' => 'fas fa-user-check', 'text' => 'Student Attendance', 'desc' => 'Daily register and monthly logs for student attendance.', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.staff-attendance.index', 'icon' => 'fas fa-user-clock', 'text' => 'Staff Attendance', 'desc' => 'Daily punch records and status for employees.', 'can' => 'reports.view.hr', 'color' => 'bg-lightblue'],
                ['route' => 'school.reports.attendance.live-log.index', 'icon' => 'fas fa-satellite-dish', 'text' => 'Attendance Live Log', 'desc' => 'Real-time feed of biometric and app attendance punches.', 'can' => 'reports.view.student', 'color' => 'bg-gradient-success'],
                ['route' => 'school.reports.attendance.attendance-submission-report', 'icon' => 'fas fa-clipboard-check', 'text' => 'Teacher Submission Report', 'desc' => 'Track whether class teachers have submitted daily attendance.', 'can' => 'reports.view.student', 'color' => 'bg-maroon'],
            ],

            'Module Reports' => [
                ['route' => 'school.reports.library.book-issue-report', 'icon' => 'fas fa-book-reader', 'text' => 'Library Issues', 'desc' => 'Track currently issued books and overdue returns.', 'can' => 'library.manage', 'color' => 'bg-purple'],
                ['route' => 'school.reports.transport.student-transport-report', 'icon' => 'fas fa-route', 'text' => 'Transport List', 'desc' => 'List of students assigned to specific vehicle routes.', 'can' => 'transport.manage', 'color' => 'bg-maroon'],
                ['route' => 'school.reports.hostel.hostel-occupancy-report', 'icon' => 'fas fa-bed', 'text' => 'Hostel Occupancy', 'desc' => 'Current room allocations and vacant bed availability.', 'can' => 'hostel.manage', 'color' => 'bg-teal'],
                ['route' => 'school.reports.inventory.inventory-stock-report', 'icon' => 'fas fa-boxes', 'text' => 'Inventory Stock', 'desc' => 'Current stock levels, categories, and item availability.', 'can' => 'inventory.manage', 'color' => 'bg-orange'],
                ['route' => 'school.reports.communication.deliverability', 'icon' => 'fas fa-envelope-open-text', 'text' => 'Email/SMS Deliverability', 'desc' => 'Analyze delivery rates and errors for communications.', 'can' => 'communicate.manage', 'color' => 'bg-primary'],
            ],
            
            'System Logs' => [
                ['route' => 'school.reports.system.logins', 'icon' => 'fas fa-sign-in-alt', 'text' => 'User Login Report', 'desc' => 'Audit trail of user logins, devices, and IP locations.', 'can' => 'reports.view.dashboard', 'color' => 'bg-gradient-navy'],
                ['route' => 'school.reports.system.generated-documents', 'icon' => 'fas fa-file-invoice', 'text' => 'Generated Documents', 'desc' => 'Archived history of certificates and ID cards.', 'can' => 'reports.view.dashboard', 'color' => 'bg-gradient-gray-dark'],
            ],
        ];

        foreach ($allReports as $tabName => $reports) {
            $allowedReports = array_filter($reports, fn($report) => $user->can($report['can']));
            if (!empty($allowedReports)) {
                $reportTabs[$tabName] = array_values($allowedReports);
            }
        }

        return $reportTabs;
    }
}
