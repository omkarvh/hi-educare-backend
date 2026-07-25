<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .sc-title-area, .sc-tabs, .sc-tab, .btn-sc-primary {
        font-family: 'Inter', sans-serif;
    }

    .sc-title-area { margin-bottom: 20px; }
    .sc-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .sc-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .sc-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    .sc-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow-x: auto;
        overflow-y: hidden;
        flex: 1 1 auto;
        min-width: 0;
        scrollbar-width: none; /* Firefox */
        -ms-overflow-style: none;  /* IE and Edge */
    }
    .sc-tabs::-webkit-scrollbar {
        display: none; /* Chrome, Safari and Opera */
    }
    
    .sc-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .sc-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .sc-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .sc-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .sc-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .sc-more .dropdown-item i { width: 18px; text-align: center; }

    .sc-tab {
        padding: 10px 5px;
        color: #64748b;
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.9rem;
        white-space: nowrap;
        display: flex;
        align-items: center;
    }
    .sc-tab:hover { color: #0f172a; text-decoration: none; }
    .sc-tab.active { color: #0f172a; font-weight: 600; }
    .sc-tab.dropdown-toggle::after { vertical-align: middle; }
    .sc-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    .sc-tab.dropdown-toggle.active::after { display: none; }

    .btn-sc-primary {
        background-color: #0284c7;
        border-color: #0284c7;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-sc-primary:hover { background-color: #0369a1; border-color: #0369a1; color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="sc-title-area">
        <h3>Study Center</h3>
        <p>Manage syllabus, learning resources, classwork, homework, and live sessions.</p>
    </div>
    <div class="d-flex gap-2">
        @if(($activeTab ?? '') == 'dashboard')
            @can('study.syllabus.manage')
            <a href="{{ route('school.study-center.syllabus.index') }}" class="btn btn-outline-primary mr-2"><i class="fas fa-sitemap mr-1"></i> <span class="d-none d-md-inline">Manage Syllabus</span></a>
            @endcan
            @can('study.live_class.manage')
            <a href="{{ route('school.study-center.live-classes.create') }}" class="btn btn-sc-primary"><i class="fas fa-video mr-1"></i> <span class="d-none d-md-inline">New Live Class</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'syllabus')
            @can('study.syllabus.manage')
            <a href="{{ route('school.study-center.syllabus.create') }}" class="btn btn-sc-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Add Syllabus Unit</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'classwork')
            @can('study.classwork.manage')
            <a href="{{ route('school.study-center.classwork.create') }}" class="btn btn-sc-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Create New Entry</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'materials')
            @can('study.material.manage')
            <a href="{{ route('school.study-center.materials.create') }}" class="btn btn-sc-primary"><i class="fas fa-upload mr-1"></i> <span class="d-none d-md-inline">Upload Material</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'homework')
            @can('study.homework.manage')
            <a href="{{ route('school.study-center.homework.create') }}" class="btn btn-sc-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Create New Homework</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'live-classes')
            @can('study.live_class.manage')
            <a href="{{ route('school.study-center.live-classes.create') }}" class="btn btn-sc-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">New Live Class</span></a>
            @endcan
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="sc-tabs-wrap">
<div class="sc-tabs" id="scTabs">
    @can('study.syllabus.manage')
    <a href="{{ route('school.study-center.dashboard') }}" class="sc-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.study-center.guide') }}" class="sc-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    <a href="{{ route('school.study-center.syllabus.index') }}" class="sc-tab {{ ($activeTab ?? '') == 'syllabus' ? 'active' : '' }}">
        <i class="fas fa-sitemap mr-1"></i> Manage Syllabus
    </a>
    @endcan
    @can('study.classwork.manage')
    <a href="{{ route('school.study-center.classwork.index') }}" class="sc-tab {{ ($activeTab ?? '') == 'classwork' ? 'active' : '' }}">
        <i class="fas fa-chalkboard-teacher mr-1"></i> Classwork & Logbook
    </a>
    @endcan
    @can('study.material.manage')
    <a href="{{ route('school.study-center.materials.index') }}" class="sc-tab {{ ($activeTab ?? '') == 'materials' ? 'active' : '' }}">
        <i class="fas fa-folder-open mr-1"></i> Manage Resources
    </a>
    @endcan
    @can('study.homework.manage')
    <a href="{{ route('school.study-center.homework.index') }}" class="sc-tab {{ ($activeTab ?? '') == 'homework' ? 'active' : '' }}">
        <i class="fas fa-tasks mr-1"></i> Homework & Assignments
    </a>
    @endcan
    @can('study.live_class.manage')
    <a href="{{ route('school.study-center.live-classes.index') }}" class="sc-tab {{ ($activeTab ?? '') == 'live-classes' ? 'active' : '' }}">
        <i class="fas fa-video mr-1"></i> Live Classes
    </a>
    @endcan
</div>
</div>
