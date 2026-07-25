<?php

namespace App\View\Components\Reports;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\Support\Str;

class QuickMenu extends Component
{
    public array $reportTabs = [];

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $this->reportTabs = $this->buildReportQuickActions();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.reports.quick-menu');
    }

    /**
     * Build the quick report links based on user permissions.
     */
    private function buildReportQuickActions(): array
    {
        $user = auth()->user();
        $actionTabs = [];

        // This is the complete array of all reports
        $allReports = [
            'Attendance' => [
                ['route' => 'school.reports.attendance.student', 'icon' => 'fas fa-user-check', 'text' => 'Student Attendance', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.staff-attendance.index', 'icon' => 'fas fa-user-clock', 'text' => 'Staff Attendance', 'can' => 'reports.view.hr', 'color' => 'bg-lightblue'],
                ['route' => 'school.reports.attendance.live-log.index', 'icon' => 'fas fa-satellite-dish', 'text' => 'Attendance Live Log', 'can' => 'reports.view.student', 'color' => 'bg-orange'],                
                ['route' => 'school.reports.attendance.attendance-submission-report', 'icon' => 'fas fa-clipboard-check', 'text' => 'Teacher Submission', 'can' => 'reports.view.student', 'color' => 'bg-maroon'],
            ],
            'Fee Collection' => [
                ['route' => 'school.reports.finance.daily-collection', 'icon' => 'fas fa-calendar-day', 'text' => 'Daily Collection', 'can' => 'reports.view.finance', 'color' => 'bg-olive'],
                ['route' => 'school.reports.finance.fee-type-collection', 'icon' => 'fas fa-tags', 'text' => 'Fee Type Collection', 'can' => 'reports.view.finance', 'color' => 'bg-purple'],
                ['route' => 'school.reports.finance.class-wise-collection', 'icon' => 'fas fa-chalkboard', 'text' => 'Class Wise Collection', 'can' => 'reports.view.finance', 'color' => 'bg-teal'],
                ['route' => 'school.reports.finance.collector-wise-report', 'icon' => 'fas fa-user-shield', 'text' => 'Collector Audit', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-navy'],
                ['route' => 'school.reports.finance.cancelled-receipts-report', 'icon' => 'fas fa-trash-alt', 'text' => 'Cancelled Receipts', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
            ],
            'Dues & Statements' => [
                ['route' => 'school.reports.finance.fee-dues', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Fee Dues Report', 'can' => 'reports.view.finance', 'color' => 'bg-warning'],
                ['route' => 'school.reports.finance.defaulters-list', 'icon' => 'fas fa-user-times', 'text' => 'Defaulters List', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.student-fee-ledger', 'icon' => 'fas fa-book', 'text' => 'Student Ledger', 'can' => 'reports.view.finance', 'color' => 'bg-info'],
                ['route' => 'school.reports.finance.head-wise-fee-report', 'icon' => 'fas fa-coins', 'text' => 'Head-wise Fee', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-indigo'],
                ['route' => 'school.reports.finance.fees-analysis', 'icon' => 'fas fa-file-excel', 'text' => 'Fees Analysis', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-teal'],
                ['route' => 'school.reports.finance.concession-report', 'icon' => 'fas fa-percentage', 'text' => 'Concession Report', 'can' => 'reports.view.finance', 'color' => 'bg-success'],
            ],
            'Financial Analysis' => [
                ['route' => 'school.reports.finance.income-report', 'icon' => 'fas fa-arrow-down', 'text' => 'Income Report', 'can' => 'reports.view.finance', 'color' => 'bg-success'],
                ['route' => 'school.reports.finance.expense-report', 'icon' => 'fas fa-arrow-up', 'text' => 'Expense Report', 'can' => 'reports.view.finance', 'color' => 'bg-danger'],
                ['route' => 'school.reports.finance.income-vs-expense', 'icon' => 'fas fa-balance-scale', 'text' => 'Income vs. Expense', 'can' => 'reports.view.finance', 'color' => 'bg-primary'],
                ['route' => 'school.reports.finance.payroll-report', 'icon' => 'fas fa-receipt', 'text' => 'Payroll Report', 'can' => 'reports.view.finance', 'color' => 'bg-indigo'],
                ['route' => 'school.reports.finance.monthly-financial-summary', 'icon' => 'fas fa-calendar-alt', 'text' => 'Monthly Summary', 'can' => 'reports.view.finance', 'color' => 'bg-gradient-navy'],
            ],
            'Academics' => [
                ['route' => 'school.reports.academics.exam-marks-report', 'icon' => 'fas fa-file-signature', 'text' => 'Exam Marks', 'can' => 'reports.view.academics', 'color' => 'bg-primary'],
                ['route' => 'school.reports.academics.student-progress-report', 'icon' => 'fas fa-chart-line', 'text' => 'Student Progress', 'can' => 'reports.view.academics', 'color' => 'bg-teal'],
                ['route' => 'school.reports.academics.class-performance-summary', 'icon' => 'fas fa-award', 'text' => 'Class Performance', 'can' => 'reports.view.academics', 'color' => 'bg-success'],
                ['route' => 'school.reports.academics.consolidated-class-performance', 'icon' => 'fas fa-layer-group', 'text' => 'Consolidated Performance', 'can' => 'reports.view.academics', 'color' => 'bg-fuchsia'],
                ['route' => 'school.cbc.cbcreports.index', 'icon' => 'fas fa-medal', 'text' => 'CBC Assessment Report', 'can' => 'cbc.report.view', 'color' => 'bg-gradient-success'],
            ],
            'Student Info' => [
                ['route' => 'school.reports.student-info.student-list-report', 'icon' => 'fas fa-users', 'text' => 'Student List', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.student-info.attendance-percentage-report', 'icon' => 'fas fa-percentage', 'text' => 'Attendance Percentage', 'can' => 'reports.view.student', 'color' => 'bg-orange'],
                ['route' => 'school.reports.student-info.admission_report', 'icon' => 'fas fa-user-plus', 'text' => 'Admission Report', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.student-info.total-strength-report', 'icon' => 'fas fa-chart-bar', 'text' => 'Total Strength', 'can' => 'reports.view.student', 'color' => 'bg-info'],
                ['route' => 'school.reports.student-info.sibling-report', 'icon' => 'fas fa-user-friends', 'text' => 'Sibling Report', 'can' => 'reports.view.student', 'color' => 'bg-info'],
            ],
            'HR' => [
                ['route' => 'school.reports.hr.staff-list-report', 'icon' => 'fas fa-id-card', 'text' => 'Staff List', 'can' => 'reports.view.hr', 'color' => 'bg-navy'],
                ['route' => 'school.reports.hr.staff-attendance-summary', 'icon' => 'fas fa-calendar-alt', 'text' => 'Staff Attendance', 'can' => 'reports.view.hr', 'color' => 'bg-lightblue'],
                ['route' => 'school.reports.hr.staff-loans-report', 'icon' => 'fas fa-hand-holding-usd', 'text' => 'Employee Loans', 'can' => 'reports.view.hr', 'color' => 'bg-success'],
                ['route' => 'school.reports.hr.statutory-compliance', 'icon' => 'fas fa-file-invoice-dollar', 'text' => 'Statutory Compliance', 'can' => 'reports.view.hr', 'color' => 'bg-danger'],
                ['route' => 'school.reports.hr.leave-balance', 'icon' => 'fas fa-plane-departure', 'text' => 'Leave Balance', 'can' => 'reports.view.hr', 'color' => 'bg-warning'],
            ],
            'Module Reports' => [
                ['route' => 'school.reports.library.book-issue-report', 'icon' => 'fas fa-book-reader', 'text' => 'Library Issues', 'can' => 'library.manage', 'color' => 'bg-purple'],
                ['route' => 'school.reports.transport.student-transport-report', 'icon' => 'fas fa-route', 'text' => 'Transport List', 'can' => 'transport.manage', 'color' => 'bg-maroon'],
                ['route' => 'school.reports.hostel.hostel-occupancy-report', 'icon' => 'fas fa-bed', 'text' => 'Hostel Occupancy', 'can' => 'hostel.manage', 'color' => 'bg-teal'],
                ['route' => 'school.reports.inventory.inventory-stock-report', 'icon' => 'fas fa-boxes', 'text' => 'Inventory Stock', 'can' => 'inventory.manage', 'color' => 'bg-orange'],
                ['route' => 'school.reports.communication.deliverability', 'icon' => 'fas fa-envelope-open-text', 'text' => 'Email/SMS Deliverability', 'can' => 'communicate.manage', 'color' => 'bg-primary'],
            ],
            'System Logs' => [
                ['route' => 'school.reports.system.logins', 'icon' => 'fas fa-sign-in-alt', 'text' => 'User Login Report', 'can' => 'reports.view.dashboard', 'color' => 'bg-gradient-navy'],
                ['route' => 'school.reports.system.generated-documents', 'icon' => 'fas fa-file-invoice', 'text' => 'Generated Documents', 'can' => 'reports.view.dashboard', 'color' => 'bg-gradient-gray-dark'],
            ],
        ];

        foreach ($allReports as $tabName => $reports) {
            $allowedReports = array_filter($reports, fn($report) => $user->can($report['can']));
            if (!empty($allowedReports)) {
                $actionTabs[$tabName] = array_values($allowedReports);
            }
        }

        return $actionTabs;
    }
}
