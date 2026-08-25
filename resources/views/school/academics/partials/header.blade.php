<style>
    /* Google Fonts - Inter */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .acad-title-area, .acad-tabs, .acad-tab, .btn-acad-primary, .btn-acad-outline {
        font-family: 'Inter', sans-serif;
    }
    
    .acad-title-area {
        margin-bottom: 20px;
    }
    
    .acad-title-area h3 {
        font-weight: 700;
        color: var(--tpl-text);
        font-size: 1.5rem;
    }

    .acad-title-area p {
        color: var(--tpl-text-3);
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .acad-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid var(--tpl-border);
        margin-bottom: 25px;
    }
    .acad-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .acad-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .acad-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .acad-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: var(--tpl-text-2); padding: 8px 16px; }
    .acad-more .dropdown-item:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .acad-more .dropdown-item.active { background: var(--tpl-primary); color: #fff; }
    .acad-more .dropdown-item i { width: 18px; text-align: center; }

    .acad-tab {
        padding: 10px 5px;
        color: var(--tpl-text-3);
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.9rem;
        white-space: nowrap;
        display: flex;
        align-items: center;
    }
    .acad-tab.dropdown-toggle::after { vertical-align: middle; }
    .acad-tab.dropdown-toggle.active::after { display: none; }

    .acad-tab:hover {
        color: var(--tpl-primary);
        text-decoration: none;
    }

    .acad-tab.active {
        color: var(--tpl-primary);
        font-weight: 600;
    }

    .acad-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: var(--tpl-primary);
    }

    .btn-acad-primary {
        background: var(--tpl-grad);
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    }
    .btn-acad-primary:hover {
        filter: brightness(1.06);
        color: #fff;
    }

    .btn-acad-outline {
        background-color: #fff;
        border: 1px solid var(--tpl-border-strong);
        color: var(--tpl-text-2);
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .btn-acad-outline:hover {
        background-color: var(--tpl-bg-soft);
    }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="acad-title-area">
        <h3>Academic Management</h3>
        <p>Configure and manage sessions, {{ terms('class', lower: true) }}, {{ terms('section', lower: true) }}, {{ terms('subject', lower: true) }}, and timetables.</p>
    </div>
    @php
        $acadAdd = match(($activeTab ?? '')) {
            'dashboard', 'classes' => ['route' => 'school.classes.create',  'label' => terms('class')],
            'sections'             => ['route' => 'school.sections.create',  'label' => terms('section')],
            'subjects'             => ['route' => 'school.subjects.create',  'label' => terms('subject')],
            default                => null,
        };
    @endphp
    @if($acadAdd)
    <div>
        <a href="{{ route($acadAdd['route']) }}" class="btn btn-acad-primary btn-sm d-md-none"><i class="fas fa-plus"></i></a>
        <a href="{{ route($acadAdd['route']) }}" class="btn btn-acad-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Add New {{ $acadAdd['label'] }}</a>
    </div>
    @endif
</div>

<!-- Tabs -->
<div class="acad-tabs-wrap">
<div class="acad-tabs" id="acadTabs">
    <a href="{{ route('school.academics.dashboard') }}" class="acad-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-th-large mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.academics.guide') }}" class="acad-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @can('academics.session.manage')
    <a href="{{ route('school.academic-sessions.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'sessions' ? 'active' : '' }}">
        <i class="fas fa-calendar-alt mr-1"></i> Sessions
    </a>
    @endcan
    @can('academics.class.manage')
    <a href="{{ route('school.classes.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'classes' ? 'active' : '' }}">
        <i class="fas fa-chalkboard mr-1"></i> @terms('class')
    </a>
    @endcan
    @can('academics.section.manage')
    <a href="{{ route('school.sections.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'sections' ? 'active' : '' }}">
        <i class="fas fa-users mr-1"></i> @terms('section')
    </a>
    @endcan
    @can('academics.subject.manage')
    <a href="{{ route('school.subjects.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'subjects' ? 'active' : '' }}">
        <i class="fas fa-book mr-1"></i> @terms('subject')
    </a>
    @endcan
    @can('academics.assign_subject.manage')
    <a href="{{ route('school.assign-subjects.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'assign-subjects' ? 'active' : '' }}">
        <i class="fas fa-link mr-1"></i> Assign @terms('subject')
    </a>
    <a href="{{ route('school.assign-electives.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'assign-electives' ? 'active' : '' }}">
        <i class="fas fa-list-ol mr-1"></i> Assign Electives
    </a>
    @endcan
    @can('academics.assign_teacher.manage')
    <a href="{{ route('school.assign-class-teacher.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'assign-teacher' ? 'active' : '' }}">
        <i class="fas fa-chalkboard-teacher mr-1"></i> Assign Teacher
    </a>
    @endcan
    @can('academics.timetable.setup')
    <a href="{{ route('school.period-sets.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'time-slots' ? 'active' : '' }}">
        <i class="fas fa-clock mr-1"></i> Manage Periods
    </a>
    @endcan
    @can('academics.timetable.manage')
    <a href="{{ route('school.timetable.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'timetable' ? 'active' : '' }}">
        <i class="fas fa-table mr-1"></i> Timetable
    </a>
    @endcan
    @can('academics.timetable.view')
    <a href="{{ route('school.timetable.teachers') }}" class="acad-tab {{ ($activeTab ?? '') == 'teacher-timetables' ? 'active' : '' }}">
        <i class="fas fa-user-clock mr-1"></i> Teacher View
    </a>
    @endcan
    @can('academics.timetable.setup')
    <a href="{{ route('school.substitutions.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'substitutions' ? 'active' : '' }}">
        <i class="fas fa-people-arrows mr-1"></i> Substitutions
    </a>
    @endcan
    @can('academics.promote.manage')
    <a href="{{ route('school.promote-students.index') }}" class="acad-tab {{ ($activeTab ?? '') == 'promote' ? 'active' : '' }}">
        <i class="fas fa-angle-double-up mr-1"></i> Promote
    </a>
    @endcan
</div>
<div class="dropdown acad-more" id="acadMore" style="display:none;">
    <a href="#" class="acad-tab acad-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="acadMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('acadTabs');
    var moreWrap = document.getElementById('acadMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.acad-more-btn') : null;
    var menu = document.getElementById('acadMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.acad-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .acad-tabs-wrap
        var wrapRight = parent.getBoundingClientRect().right;

        // Everything already fits?
        var last = items[items.length - 1];
        if (!last || last.getBoundingClientRect().right <= wrapRight) return;

        // Reserve room for the "More" button.
        var limit = wrapRight - 120;
        var overflow = [];
        items.forEach(function (el) {
            if (el.getBoundingClientRect().right > limit) overflow.push(el);
        });
        if (!overflow.length) return;

        var hasActive = false;
        overflow.forEach(function (el) {
            el.style.display = 'none';
            var a = document.createElement('a');
            a.href = el.getAttribute('href');
            a.className = 'dropdown-item' + (el.classList.contains('active') ? ' active' : '');
            a.innerHTML = el.innerHTML;
            menu.appendChild(a);
            if (el.classList.contains('active')) hasActive = true;
        });
        moreWrap.style.display = '';
        if (hasActive) moreBtn.classList.add('active');
    }

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }
    ready(function () {
        layout();
        window.addEventListener('load', layout);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(layout);
        var t;
        window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(layout, 120); });
    });
})();
</script>
