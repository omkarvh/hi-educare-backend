<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .ast-title-area, .ast-tabs, .ast-tab, .btn-ast-primary { font-family: 'Inter', sans-serif; }
    .ast-title-area { margin-bottom: 20px; }
    .ast-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; margin-bottom: 2px; }
    .ast-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .ast-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; }
    .ast-tabs { display: flex; flex-wrap: wrap; align-items: stretch; gap: 0 18px; flex: 1 1 auto; min-width: 0; }
    .ast-tab {
        padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none;
        position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center;
    }
    .ast-tab:hover { color: #0f172a; text-decoration: none; }
    .ast-tab.active { color: var(--tpl-primary); font-weight: 600; }
    .ast-tab.active::after {
        content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: var(--tpl-primary);
    }
    .btn-ast-primary { background-color: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; font-weight: 600; border-radius: 6px; }
    .btn-ast-primary:hover { background-color: var(--tpl-primary-deep); border-color: var(--tpl-primary-deep); color: #fff; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="ast-title-area">
        <h3>Asset Management</h3>
        <p>Register, tag, allocate, depreciate and maintain every fixed asset across the school.</p>
    </div>
    <div>
        @can('asset.assets.manage')
            @if(($activeTab ?? '') === 'assets' || ($activeTab ?? '') === 'dashboard')
            <a href="{{ route('school.assets.assets.create') }}" class="btn btn-ast-primary">
                <i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Register Asset</span>
            </a>
            @endif
        @endcan
    </div>
</div>

<div class="ast-tabs-wrap">
<div class="ast-tabs">
    @can('asset.dashboard.view')
    <a href="{{ route('school.assets.dashboard') }}" class="ast-tab {{ ($activeTab ?? '') === 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.assets.guide') }}" class="ast-tab {{ ($activeTab ?? '') === 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('asset.assets.manage')
    <a href="{{ route('school.assets.assets.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'assets' ? 'active' : '' }}">
        <i class="fas fa-cubes mr-1"></i> Asset Register
    </a>
    <a href="{{ route('school.assets.categories.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'categories' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Categories
    </a>
    @endcan
    @can('asset.assignments.manage')
    <a href="{{ route('school.assets.assignments.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'assignments' ? 'active' : '' }}">
        <i class="fas fa-people-carry mr-1"></i> Allocations
    </a>
    @endcan
    @can('asset.depreciation.manage')
    <a href="{{ route('school.assets.depreciation.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'depreciation' ? 'active' : '' }}">
        <i class="fas fa-chart-line mr-1"></i> Depreciation
    </a>
    @endcan
    @can('asset.maintenance.manage')
    <a href="{{ route('school.assets.maintenance.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'maintenance' ? 'active' : '' }}">
        <i class="fas fa-tools mr-1"></i> Maintenance
    </a>
    @endcan
    @can('asset.disposal.manage')
    <a href="{{ route('school.assets.disposals.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'disposals' ? 'active' : '' }}">
        <i class="fas fa-recycle mr-1"></i> Disposals
    </a>
    @endcan
    @can('asset.audit.manage')
    <a href="{{ route('school.assets.audits.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'audits' ? 'active' : '' }}">
        <i class="fas fa-clipboard-check mr-1"></i> Audits
    </a>
    @endcan
    @can('asset.reports.view')
    <a href="{{ route('school.assets.reports.index') }}" class="ast-tab {{ ($activeTab ?? '') === 'reports' ? 'active' : '' }}">
        <i class="fas fa-chart-bar mr-1"></i> Reports
    </a>
    @endcan
</div>
</div>
