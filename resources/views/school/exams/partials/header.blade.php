<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .ex-title-area, .ex-tabs, .ex-tab, .btn-ex-primary {
        font-family: 'Inter', sans-serif;
    }

    .ex-title-area { margin-bottom: 20px; }
    .ex-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .ex-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .ex-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    .ex-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .ex-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .ex-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .ex-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .ex-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .ex-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .ex-more .dropdown-item i { width: 18px; text-align: center; }

    .ex-tab {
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
    .ex-tab:hover { color: #0f172a; text-decoration: none; }
    .ex-tab.active { color: #0f172a; font-weight: 600; }
    .ex-tab.dropdown-toggle::after { vertical-align: middle; }
    .ex-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    .ex-tab.dropdown-toggle.active::after { display: none; }

    .btn-ex-primary {
        background-color: var(--tpl-primary);
        border-color: var(--tpl-primary);
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-ex-primary:hover { background-color: var(--tpl-primary-deep); border-color: var(--tpl-primary-deep); color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="ex-title-area">
        <h3>Offline Examinations</h3>
        <p>Set up exams, schedule papers, enter marks, and generate report cards across the school.</p>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
        @can('exam.setup.manage')
        {{-- Opens the Quick Exam Setup slide-in drawer (no page leave). --}}
        <button type="button" class="btn tpl-btn-ghost" data-esw-open>
            <i class="fas fa-magic mr-1"></i> <span class="d-none d-md-inline">Quick Setup</span>
        </button>
        @endcan
        @if(in_array(($activeTab ?? ''), ['dashboard', 'guide']))
            @can('exam.setup.manage')
            <a href="{{ route('school.exams.index') }}" class="btn btn-ex-primary"><i class="fas fa-list-alt mr-1"></i> <span class="d-none d-md-inline">Manage Exams</span></a>
            @endcan
        @endif
    </div>
</div>

@can('exam.setup.manage')
@include('school.exams.setup-wizard._drawer')
@endcan

<!-- Tabs -->
<div class="ex-tabs-wrap">
<div class="ex-tabs" id="exTabs">
    @can('exam.dashboard.view')
    <a href="{{ route('school.exams-dashboard.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.exams-dashboard.guide') }}" class="ex-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('exam.setup.manage')
    <a href="{{ route('school.exams.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'exams' ? 'active' : '' }}">
        <i class="fas fa-list-alt mr-1"></i> Manage Exams
    </a>
    <a href="{{ route('school.exam-types.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'exam-types' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Exam Types
    </a>
    <a href="{{ route('school.grades.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'grades' ? 'active' : '' }}">
        <i class="fas fa-award mr-1"></i> Manage Grades
    </a>
    <a href="{{ route('school.cocurricular-areas.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'cocurricular-areas' ? 'active' : '' }}">
        <i class="fas fa-palette mr-1"></i> Cocurricular Areas
    </a>
    @endcan
    @can('exam.schedule.manage')
    <a href="{{ route('school.exam-schedule.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'schedule' ? 'active' : '' }}">
        <i class="fas fa-calendar-alt mr-1"></i> Schedule &amp; Marks Setup
    </a>
    @endcan
    @can('exam.marks.entry')
    <a href="{{ route('school.exam-marks.entry') }}" class="ex-tab {{ ($activeTab ?? '') == 'enter-marks' ? 'active' : '' }}">
        <i class="fas fa-edit mr-1"></i> Enter Marks
    </a>
    <a href="{{ route('school.cocurricular-grades.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'cocurricular-grades' ? 'active' : '' }}">
        <i class="fas fa-star mr-1"></i> Cocurricular Grades
    </a>
    <a href="{{ route('school.marksheet-remarks.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'remarks' ? 'active' : '' }}">
        <i class="fas fa-comment-dots mr-1"></i> Teacher Remarks
    </a>
    @endcan
    @can('exam.marksheet.generate')
    <a href="{{ route('school.report-card-setups.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'report-card-setups' ? 'active' : '' }}">
        <i class="fas fa-tools mr-1"></i> Report Card Setups
    </a>
    <a href="{{ route('school.marksheet.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'marksheet' ? 'active' : '' }}">
        <i class="fas fa-print mr-1"></i> Generate Marksheet
    </a>
    @endcan
    @can('exam.marksheet.upload')
    <a href="{{ route('school.marksheet.upload') }}" class="ex-tab {{ ($activeTab ?? '') == 'upload-marksheet' ? 'active' : '' }}">
        <i class="fas fa-file-upload mr-1"></i> Upload Marksheet
    </a>
    <a href="{{ route('school.marksheet.upload.list') }}" class="ex-tab {{ ($activeTab ?? '') == 'manage-uploads' ? 'active' : '' }}">
        <i class="fas fa-tasks mr-1"></i> Manage Uploads
    </a>
    @endcan
    @can('exam.setup.manage')
    <a href="{{ route('school.admit-cards.index') }}" class="ex-tab {{ ($activeTab ?? '') == 'admit-cards' ? 'active' : '' }}">
        <i class="fas fa-id-card mr-1"></i> Admit Cards
    </a>
    @endcan
</div>
<div class="dropdown ex-more" id="exMore" style="display:none;">
    <a href="#" class="ex-tab ex-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="exMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('exTabs');
    var moreWrap = document.getElementById('exMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.ex-more-btn') : null;
    var menu = document.getElementById('exMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.ex-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .ex-tabs-wrap
        var wrapRight = parent.getBoundingClientRect().right;

        // Everything already fits?
        var last = items[items.length - 1];
        if (!last || last.getBoundingClientRect().right <= wrapRight) return;

        // Reserve room for the "More" button.
        var limit = wrapRight - 110;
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
