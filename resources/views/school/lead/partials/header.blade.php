@php($tab = $activeTab ?? '')
<style>
    .lead-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; margin-bottom: 2px; }
    .lead-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }
    .lead-tabs { display: flex; gap: 8px; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; flex-wrap: nowrap; }
    .lead-tabs::-webkit-scrollbar { display: none; }
    .lead-tab { padding: 10px 6px; color: #64748b; font-weight: 500; text-decoration: none; position: relative; font-size: 0.9rem; white-space: nowrap; }
    .lead-tab:hover { color: #0f172a; text-decoration: none; }
    .lead-tab.active { color: #4f46e5; font-weight: 600; }
    .lead-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #4f46e5; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="lead-title-area">
        <h3><i class="fas fa-funnel-dollar mr-2" style="color:#4f46e5"></i>Lead Management</h3>
        <p>Capture every admission lead, work it through the pipeline, and convert the winners into students.</p>
    </div>
    <div>
        <a href="{{ route('school.leads.board') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-columns mr-2"></i> Pipeline Board</a>
    </div>
</div>

<div class="lead-tabs">
    <a href="{{ route('school.leads.dashboard') }}" class="lead-tab {{ $tab === 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.leads.board') }}" class="lead-tab {{ $tab === 'board' ? 'active' : '' }}">
        <i class="fas fa-columns mr-1"></i> Pipeline Board
    </a>
    <a href="{{ route('school.leads.index') }}" class="lead-tab {{ $tab === 'list' ? 'active' : '' }}">
        <i class="fas fa-list-ul mr-1"></i> All Leads
    </a>
    <a href="{{ route('school.leads.tasks') }}" class="lead-tab {{ $tab === 'tasks' ? 'active' : '' }}">
        <i class="fas fa-bell mr-1"></i> Follow-ups
    </a>
    @can('lead.settings.manage')
    <a href="{{ route('school.leads.settings.index') }}" class="lead-tab {{ $tab === 'settings' ? 'active' : '' }}">
        <i class="fas fa-sliders-h mr-1"></i> Sources &amp; Stages
    </a>
    @endcan
    <a href="{{ route('school.leads.guide') }}" class="lead-tab {{ $tab === 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
</div>
