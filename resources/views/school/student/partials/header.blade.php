<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .st-title-area, .st-tabs, .st-tab, .btn-st-primary {
        font-family: 'Inter', sans-serif;
    }

    .st-title-area { margin-bottom: 20px; }
    .st-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .st-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .st-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    .st-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .st-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .st-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .st-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .st-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .st-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .st-more .dropdown-item i { width: 18px; text-align: center; }

    .st-tab {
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
    .st-tab:hover { color: #0f172a; text-decoration: none; }
    .st-tab.active { color: #0f172a; font-weight: 600; }
    .st-tab.dropdown-toggle::after { vertical-align: middle; }
    .st-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    .st-tab.dropdown-toggle.active::after { display: none; }

    .btn-st-primary {
        background-color: var(--tpl-primary);
        border-color: var(--tpl-primary);
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-st-primary:hover { background-color: var(--tpl-primary-deep); border-color: var(--tpl-primary-deep); color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="st-title-area">
        <h3>Student Information</h3>
        <p>Manage admissions, attendance, behavior, categories, and houses across the school.</p>
    </div>
    <div>
        @if(in_array(($activeTab ?? ''), ['dashboard', 'students']))
            @can('students.face_search')
            <a href="{{ route('school.students.face-search.index') }}" class="btn btn-outline-secondary mr-2"><i class="fas fa-camera-retro mr-1"></i> <span class="d-none d-md-inline">Search by Photo</span></a>
            @endcan
            @can('student.manage')
            <a href="{{ route('school.students.create') }}" class="btn btn-st-primary"><i class="fas fa-user-plus mr-1"></i> <span class="d-none d-md-inline">Add Student</span></a>
            @endcan
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="st-tabs-wrap">
<div class="st-tabs" id="stTabs">
    @can('student.dashboard.view')
    <a href="{{ route('school.student-dashboard.index') }}" class="st-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.student-dashboard.guide') }}" class="st-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('student.manage')
    <a href="{{ route('school.students.create') }}" class="st-tab {{ ($activeTab ?? '') == 'admission' ? 'active' : '' }}">
        <i class="fas fa-user-plus mr-1"></i> Student Admission
    </a>
    <a href="{{ route('school.students.index') }}" class="st-tab {{ ($activeTab ?? '') == 'students' ? 'active' : '' }}">
        <i class="fas fa-list-alt mr-1"></i> Student List
    </a>
    @endcan
    @can('students.face_search')
    <a href="{{ route('school.students.face-search.index') }}" class="st-tab {{ ($activeTab ?? '') == 'face-search' ? 'active' : '' }}">
        <i class="fas fa-camera-retro mr-1"></i> Search by Photo
    </a>
    @endcan
    @can('student.attendance.manage')
    <a href="{{ route('school.student-attendance.index') }}" class="st-tab {{ ($activeTab ?? '') == 'attendance' ? 'active' : '' }}">
        <i class="fas fa-clipboard-check mr-1"></i> Student Attendance
    </a>
    @endcan
    @can('student.behavior.manage')
    <a href="{{ route('school.student-behavior.index') }}" class="st-tab {{ ($activeTab ?? '') == 'behavior' ? 'active' : '' }}">
        <i class="fas fa-user-shield mr-1"></i> Behavior Records
    </a>
    @endcan
    @can('student.manage')
    <a href="{{ route('school.student-houses.index') }}" class="st-tab {{ ($activeTab ?? '') == 'houses' ? 'active' : '' }}">
        <i class="fas fa-home mr-1"></i> Student Houses
    </a>
    @endcan
    @can('student.category.manage')
    <a href="{{ route('school.student-categories.index') }}" class="st-tab {{ ($activeTab ?? '') == 'categories' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Student Categories
    </a>
    @endcan
    @can('student.disable.manage')
    <a href="{{ route('school.student-exits.index') }}" class="st-tab {{ in_array(($activeTab ?? ''), ['disabled', 'exits']) ? 'active' : '' }}">
        <i class="fas fa-user-slash mr-1"></i> TC &amp; Exit
    </a>
    @endcan
    @can('student.manage')
    <a href="{{ route('school.students.bulk-upload.create') }}" class="st-tab {{ ($activeTab ?? '') == 'bulk-upload' ? 'active' : '' }}">
        <i class="fas fa-upload mr-1"></i> Bulk Upload
    </a>
    <a href="{{ route('school.students.bulk-photo-upload.create') }}" class="st-tab {{ ($activeTab ?? '') == 'bulk-photos' ? 'active' : '' }}">
        <i class="fas fa-camera mr-1"></i> Bulk Photos
    </a>
    <a href="{{ route('school.student-health.index') }}" class="st-tab {{ ($activeTab ?? '') == 'health' ? 'active' : '' }}">
        <i class="fas fa-heartbeat mr-1"></i> Health Records
    </a>
    @endcan
</div>
<div class="dropdown st-more" id="stMore" style="display:none;">
    <a href="#" class="st-tab st-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="stMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('stTabs');
    var moreWrap = document.getElementById('stMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.st-more-btn') : null;
    var menu = document.getElementById('stMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.st-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .st-tabs-wrap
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
