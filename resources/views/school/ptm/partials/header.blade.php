<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .ptm-title-area, .ptm-tabs, .ptm-tab, .btn-ptm-primary { font-family: 'Inter', sans-serif; }
    .ptm-title-area { margin-bottom: 20px; }
    .ptm-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .ptm-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .ptm-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; max-width: 100%; }
    /* Horizontally scrollable on overflow (mobile-friendly), scrollbar hidden. */
    .ptm-tabs {
        display: flex; flex-wrap: nowrap; align-items: stretch; gap: 0 18px;
        flex: 1 1 auto; min-width: 0;
        overflow-x: auto; -webkit-overflow-scrolling: touch;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .ptm-tabs::-webkit-scrollbar { display: none; }
    .ptm-tab {
        padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none;
        position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center;
        flex: 0 0 auto;
    }
    @media (max-width: 575px) {
        .ptm-tabs { gap: 0 14px; }
        .ptm-tab { font-size: 0.85rem; }
        .ptm-title-area h3 { font-size: 1.25rem; }
    }
    .ptm-tab:hover { color: #0f172a; text-decoration: none; }
    .ptm-tab.active { color: #0f172a; font-weight: 600; }
    .ptm-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #0f172a; }

    .btn-ptm-primary { background-color: #0284c7; border-color: #0284c7; color: #fff; font-weight: 600; border-radius: 6px; }
    .btn-ptm-primary:hover { background-color: #0369a1; border-color: #0369a1; color: #fff; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="ptm-title-area">
        <h3>Parent–Teacher Meetings</h3>
        <p>Schedule PTMs, invite guardians, record attendance &amp; remarks, and capture feedback.</p>
    </div>
    <div>
        @can('ptm.meeting.manage')
            <a href="{{ route('school.ptm.meetings.create') }}" class="btn btn-ptm-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Schedule Meeting</span></a>
        @endcan
    </div>
</div>

<div class="ptm-tabs-wrap">
    <div class="ptm-tabs">
        @can('ptm.dashboard.view')
        <a href="{{ route('school.ptm.dashboard') }}" class="ptm-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
        </a>
        @endcan
        @can('ptm.meeting.manage')
        <a href="{{ route('school.ptm.meetings.index') }}" class="ptm-tab {{ ($activeTab ?? '') == 'meetings' ? 'active' : '' }}">
            <i class="fas fa-handshake mr-1"></i> Schedule Meetings
        </a>
        @endcan
        @canany(['ptm.attendance.manage', 'ptm.remark.manage'])
        <a href="{{ route('school.ptm.record.index') }}" class="ptm-tab {{ ($activeTab ?? '') == 'record' ? 'active' : '' }}">
            <i class="fas fa-clipboard-check mr-1"></i> Attendance &amp; Remarks
        </a>
        @endcanany
        @can('ptm.followup.manage')
        <a href="{{ route('school.ptm.followups.index') }}" class="ptm-tab {{ ($activeTab ?? '') == 'followups' ? 'active' : '' }}">
            <i class="fas fa-tasks mr-1"></i> Follow-ups
        </a>
        @endcan
        @can('ptm.report.view')
        <a href="{{ route('school.ptm.reports.index') }}" class="ptm-tab {{ ($activeTab ?? '') == 'reports' ? 'active' : '' }}">
            <i class="fas fa-chart-bar mr-1"></i> Reports
        </a>
        @endcan
        @can('ptm.dashboard.view')
        <a href="{{ route('school.ptm.guide') }}" class="ptm-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
            <i class="fas fa-book-open mr-1"></i> Guide
        </a>
        @endcan
    </div>
</div>
