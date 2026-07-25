<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

    .pa-title-area, .pa-tabs, .pa-tab, .btn-pa-primary, .pa-card, .pa-table { font-family: 'Inter', sans-serif; }
    .pa-title-area { margin-bottom: 20px; }
    .pa-title-area h3 { font-weight: 800; color: #0f172a; font-size: 1.5rem; margin-bottom: 2px; }
    .pa-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .pa-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; max-width: 100%; }
    .pa-tabs {
        display: flex; flex-wrap: nowrap; align-items: stretch; gap: 0 18px;
        flex: 1 1 auto; min-width: 0; overflow-x: auto; -webkit-overflow-scrolling: touch;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .pa-tabs::-webkit-scrollbar { display: none; }
    .pa-tab {
        padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none;
        position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center; flex: 0 0 auto;
    }
    .pa-tab:hover { color: #0f172a; text-decoration: none; }
    .pa-tab.active { color: #0f172a; font-weight: 600; }
    .pa-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #2563eb; }
    @media (max-width: 575px) {
        .pa-tabs { gap: 0 14px; } .pa-tab { font-size: 0.85rem; } .pa-title-area h3 { font-size: 1.25rem; }
    }

    .btn-pa-primary { background-color: #2563eb; border-color: #2563eb; color: #fff; font-weight: 600; border-radius: 6px; }
    .btn-pa-primary:hover { background-color: #1d4ed8; border-color: #1d4ed8; color: #fff; }

    /* Shared card / stat / table styling for the module */
    .pa-card { background: #fff; border-radius: 12px; border: 1px solid #eef0f4; box-shadow: 0 2px 5px rgba(0,0,0,0.04); margin-bottom: 20px; }
    .pa-stat-card { display: flex; align-items: center; padding: 18px 20px; transition: transform .2s ease, box-shadow .2s ease; }
    .pa-stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.05); }
    .pa-stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; margin-right: 15px; flex-shrink: 0; }
    .pa-bg-blue { background: #dbeafe; color: #2563eb; } .pa-bg-emerald { background: #d1fae5; color: #059669; }
    .pa-bg-amber { background: #fef3c7; color: #d97706; } .pa-bg-violet { background: #ede9fe; color: #7c3aed; }
    .pa-bg-slate { background: #f1f5f9; color: #64748b; }
    .pa-stat-value { font-size: 1.7rem; font-weight: 800; color: #0f172a; line-height: 1.1; margin-top: 4px; }
    .pa-stat-label { font-size: 0.72rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
    .pa-section-title { font-size: 1.02rem; font-weight: 700; color: #0f172a; padding: 16px 20px; border-bottom: 1px solid #eef0f4; display: flex; justify-content: space-between; align-items: center; }
    .pa-empty { text-align: center; padding: 34px 15px; color: #94a3b8; }
    .pa-empty i { font-size: 2.2rem; opacity: .25; display: block; margin-bottom: 8px; }
    .pa-table { width: 100%; font-size: 0.86rem; }
    .pa-table thead th { font-size: 0.68rem; text-transform: uppercase; letter-spacing: .4px; color: #94a3b8; font-weight: 700; padding: 11px 16px; border-bottom: 1px solid #eef0f4; }
    .pa-table tbody td { padding: 12px 16px; border-bottom: 1px solid #f4f6f9; vertical-align: middle; }
    .pa-table tbody tr:hover { background: #f8fafc; }
    .pa-badge { font-size: 0.66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; padding: 3px 9px; border-radius: 6px; white-space: nowrap; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="pa-title-area">
        <h3><i class="fas fa-clipboard-check mr-2" style="color:#2563eb;"></i>Assessment</h3>
        <p>Lightweight daily &amp; weekly tests — fast mark entry, auto marksheets, and over-time analytics.</p>
    </div>
    <div>
        @can('create', \App\Models\Assessment::class)
            <a href="{{ route('school.assessment.assessments.create') }}" class="btn btn-pa-primary">
                <i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">New Assessment</span>
            </a>
        @endcan
    </div>
</div>

<div class="pa-tabs-wrap">
    <div class="pa-tabs">
        @can('assessment.dashboard.view')
        <a href="{{ route('school.assessment.dashboard') }}" class="pa-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
        </a>
        <a href="{{ route('school.assessment.assessments.index') }}" class="pa-tab {{ ($activeTab ?? '') == 'assessments' ? 'active' : '' }}">
            <i class="fas fa-list-ol mr-1"></i> Assessments
        </a>
        @endcan
        @can('assessment.report.view')
        <a href="{{ route('school.assessment.reports.index') }}" class="pa-tab {{ ($activeTab ?? '') == 'reports' ? 'active' : '' }}">
            <i class="fas fa-chart-line mr-1"></i> Analytics
        </a>
        <a href="{{ route('school.assessment.reports.student') }}" class="pa-tab {{ ($activeTab ?? '') == 'students' ? 'active' : '' }}">
            <i class="fas fa-user-graduate mr-1"></i> Student Report
        </a>
        <a href="{{ route('school.assessment.reports.ranking') }}" class="pa-tab {{ ($activeTab ?? '') == 'ranking' ? 'active' : '' }}">
            <i class="fas fa-trophy mr-1"></i> Rank List
        </a>
        @endcan
        @can('assessment.dashboard.view')
        <a href="{{ route('school.assessment.guide') }}" class="pa-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
            <i class="fas fa-book-open mr-1"></i> Guide
        </a>
        @endcan
    </div>
</div>
