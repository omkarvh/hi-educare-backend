<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .osm-title-area, .osm-tabs, .osm-tab, .btn-osm-primary { font-family: 'Inter', sans-serif; }
    .osm-title-area { margin-bottom: 20px; }
    .osm-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .osm-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .osm-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; max-width: 100%; }
    .osm-tabs {
        display: flex; flex-wrap: nowrap; align-items: stretch; gap: 0 18px;
        flex: 1 1 auto; min-width: 0;
        overflow-x: auto; -webkit-overflow-scrolling: touch;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .osm-tabs::-webkit-scrollbar { display: none; }
    .osm-tab {
        padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none;
        position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center;
        flex: 0 0 auto;
    }
    @media (max-width: 575px) {
        .osm-tabs { gap: 0 14px; }
        .osm-tab { font-size: 0.85rem; }
        .osm-title-area h3 { font-size: 1.25rem; }
    }
    .osm-tab:hover { color: #0f172a; text-decoration: none; }
    .osm-tab.active { color: #0f172a; font-weight: 600; }
    .osm-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #0f172a; }

    .btn-osm-primary { background-color: #7c3aed; border-color: #7c3aed; color: #fff; font-weight: 600; border-radius: 6px; }
    .btn-osm-primary:hover { background-color: #6d28d9; border-color: #6d28d9; color: #fff; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="osm-title-area">
        <h3>Digital Evaluation</h3>
        <p>On-screen marking of scanned answer sheets — upload, evaluate question-by-question, and report.</p>
    </div>
    <div>
        @can('osm.session.manage')
            <a href="{{ route('school.osm.sessions.create') }}" class="btn btn-osm-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">New Session</span></a>
        @endcan
    </div>
</div>

<div class="osm-tabs-wrap">
    <div class="osm-tabs">
        @can('osm.dashboard.view')
        <a href="{{ route('school.osm.dashboard') }}" class="osm-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
        </a>
        @endcan
        @can('osm.session.manage')
        <a href="{{ route('school.osm.sessions.index') }}" class="osm-tab {{ ($activeTab ?? '') == 'sessions' ? 'active' : '' }}">
            <i class="fas fa-layer-group mr-1"></i> Sessions
        </a>
        @endcan
        @can('osm.evaluate.manage')
        <a href="{{ route('school.osm.evaluate.index') }}" class="osm-tab {{ ($activeTab ?? '') == 'evaluate' ? 'active' : '' }}">
            <i class="fas fa-pen-nib mr-1"></i> Evaluate
        </a>
        @endcan
        @can('osm.moderate.manage')
        <a href="{{ route('school.osm.moderation.index') }}" class="osm-tab {{ ($activeTab ?? '') == 'moderation' ? 'active' : '' }}">
            <i class="fas fa-balance-scale mr-1"></i> Moderation
        </a>
        @endcan
        @can('osm.report.view')
        <a href="{{ route('school.osm.reports.index') }}" class="osm-tab {{ ($activeTab ?? '') == 'reports' ? 'active' : '' }}">
            <i class="fas fa-chart-bar mr-1"></i> Reports
        </a>
        @endcan
        @can('osm.dashboard.view')
        <a href="{{ route('school.osm.guide') }}" class="osm-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
            <i class="fas fa-book-open mr-1"></i> Guide
        </a>
        @endcan
    </div>
</div>
