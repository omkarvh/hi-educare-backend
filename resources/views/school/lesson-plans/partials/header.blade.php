<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .lp-title-area, .lp-tabs, .lp-tab, .btn-lp-primary { font-family: 'Inter', sans-serif; }
    .lp-title-area { margin-bottom: 20px; }
    .lp-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .lp-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .lp-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; max-width: 100%; }
    .lp-tabs {
        display: flex; flex-wrap: nowrap; align-items: stretch; gap: 0 18px;
        flex: 1 1 auto; min-width: 0;
        overflow-x: auto; -webkit-overflow-scrolling: touch;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .lp-tabs::-webkit-scrollbar { display: none; }
    .lp-tab {
        padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none;
        position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center;
        flex: 0 0 auto;
    }
    @media (max-width: 575px) {
        .lp-tabs { gap: 0 14px; }
        .lp-tab { font-size: 0.85rem; }
        .lp-title-area h3 { font-size: 1.25rem; }
    }
    .lp-tab:hover { color: #0f172a; text-decoration: none; }
    .lp-tab.active { color: #0f172a; font-weight: 600; }
    .lp-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #0f172a; }

    .btn-lp-primary { background-color: #0284c7; border-color: #0284c7; color: #fff; font-weight: 600; border-radius: 6px; }
    .btn-lp-primary:hover { background-color: #0369a1; border-color: #0369a1; color: #fff; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="lp-title-area">
        <h3>Lesson Planner</h3>
        <p>Plan the week ahead — objectives, methods, syllabus topics — submit for approval, then track coverage.</p>
    </div>
    <div>
        @can('lesson_plan.plan.manage')
            <a href="{{ route('school.lesson-plans.plans.create') }}" class="btn btn-lp-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">New Lesson Plan</span></a>
        @endcan
    </div>
</div>

<div class="lp-tabs-wrap">
    <div class="lp-tabs">
        @can('lesson_plan.dashboard.view')
        <a href="{{ route('school.lesson-plans.dashboard') }}" class="lp-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
        </a>
        @endcan
        @can('lesson_plan.plan.manage')
        <a href="{{ route('school.lesson-plans.plans.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'plans' ? 'active' : '' }}">
            <i class="fas fa-clipboard-list mr-1"></i> Lesson Plans
        </a>
        @endcan
        @can('lesson_plan.review')
        <a href="{{ route('school.lesson-plans.review.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'review' ? 'active' : '' }}">
            <i class="fas fa-user-check mr-1"></i> Review (HOD)
        </a>
        @endcan
        @can('lesson_plan.approve')
        <a href="{{ route('school.lesson-plans.approvals.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'approvals' ? 'active' : '' }}">
            <i class="fas fa-stamp mr-1"></i> Approvals
        </a>
        @endcan
        @can('lesson_plan.coverage.manage')
        <a href="{{ route('school.lesson-plans.coverage.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'coverage' ? 'active' : '' }}">
            <i class="fas fa-clipboard-check mr-1"></i> Coverage
        </a>
        @endcan
        @can('lesson_plan.report.view')
        <a href="{{ route('school.lesson-plans.reports.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'reports' ? 'active' : '' }}">
            <i class="fas fa-chart-line mr-1"></i> Reports
        </a>
        @endcan
        @can('lesson_plan.settings.manage')
        <a href="{{ route('school.lesson-plans.settings.index') }}" class="lp-tab {{ ($activeTab ?? '') == 'settings' ? 'active' : '' }}">
            <i class="fas fa-cog mr-1"></i> Settings
        </a>
        @endcan
        @can('lesson_plan.dashboard.view')
        <a href="{{ route('school.lesson-plans.guide') }}" class="lp-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
            <i class="fas fa-book-open mr-1"></i> Guide
        </a>
        @endcan
    </div>
</div>
