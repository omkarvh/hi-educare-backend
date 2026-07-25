<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .hr-title-area, .hr-tabs, .hr-tab, .btn-hr-primary {
        font-family: 'Inter', sans-serif;
    }

    .hr-title-area { margin-bottom: 20px; }
    .hr-title-area h3 { font-weight: 700; color: var(--tpl-text); font-size: 1.5rem; }
    .hr-title-area p { color: var(--tpl-text-3); font-size: 0.9rem; margin-bottom: 0; }

    .hr-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid var(--tpl-border);
        margin-bottom: 25px;
    }
    .hr-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .hr-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .hr-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .hr-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: var(--tpl-text-2); padding: 8px 16px; }
    .hr-more .dropdown-item:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .hr-more .dropdown-item.active { background: var(--tpl-primary); color: #fff; }
    .hr-more .dropdown-item i { width: 18px; text-align: center; }

    .hr-tab {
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
    .hr-tab:hover { color: var(--tpl-primary); text-decoration: none; }
    .hr-tab.active { color: var(--tpl-primary); font-weight: 600; }
    .hr-tab.dropdown-toggle::after { vertical-align: middle; }
    .hr-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: var(--tpl-primary);
    }
    .hr-tab.dropdown-toggle.active::after { display: none; }

    .btn-hr-primary {
        background: var(--tpl-grad);
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    }
    .btn-hr-primary:hover { filter: brightness(1.06); color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="hr-title-area">
        <h3>Human Resource</h3>
        <p>Manage staff, attendance, leaves, payroll, and loans across the school.</p>
    </div>
    <div>
        @if(in_array(($activeTab ?? ''), ['dashboard', 'staff']))
            @can('hr.staff.manage')
            <a href="{{ route('school.staff.create') }}" class="btn btn-hr-primary"><i class="fas fa-user-plus mr-1"></i> <span class="d-none d-md-inline">Add Staff</span></a>
            @endcan
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="hr-tabs-wrap">
<div class="hr-tabs" id="hrTabs">
    @can('hr.dashboard.view')
    <a href="{{ route('school.hr-dashboard.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.hr-dashboard.guide') }}" class="hr-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('hr.staff.view')
    <a href="{{ route('school.staff.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'staff' ? 'active' : '' }}">
        <i class="fas fa-users mr-1"></i> Staff Directory
    </a>
    @endcan
    @can('hr.staff_attendance.manage')
    <a href="{{ route('school.staff-attendance.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'attendance' ? 'active' : '' }}">
        <i class="fas fa-clipboard-check mr-1"></i> Attendance
    </a>
    @endcan
    @can('hr.leave.approve')
    <a href="{{ route('school.approve-leave.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'approve-leave' ? 'active' : '' }}">
        <i class="fas fa-check-double mr-1"></i> Approve Leave
    </a>
    <a href="{{ route('school.leave-types.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'leave-types' ? 'active' : '' }}">
        <i class="fas fa-list-ul mr-1"></i> Leave Types
    </a>
    @endcan
    @can('hr.leave.apply')
    <a href="{{ route('school.apply-leave.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'apply-leave' ? 'active' : '' }}">
        <i class="fas fa-plane-departure mr-1"></i> Apply Leave
    </a>
    @endcan
    @can('hr.payroll.manage')
    <a href="{{ route('school.staff-salary.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'salary' ? 'active' : '' }}">
        <i class="fas fa-wallet mr-1"></i> Set Salary
    </a>
    <a href="{{ route('school.salary-templates.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'salary-templates' ? 'active' : '' }}">
        <i class="fas fa-layer-group mr-1"></i> Salary Templates
    </a>
    <a href="{{ route('school.payroll.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'payroll' ? 'active' : '' }}">
        <i class="fas fa-file-invoice-dollar mr-1"></i> Payroll
    </a>
    @endcan
    <a href="{{ route('school.loans.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'loans' ? 'active' : '' }}">
        <i class="fas fa-hand-holding-usd mr-1"></i> Loans
    </a>
    @canany(['hr.appraisal.manage', 'hr.appraisal.review'])
    <a href="{{ route('school.appraisals.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'appraisals' ? 'active' : '' }}">
        <i class="fas fa-star-half-alt mr-1"></i> Appraisals
    </a>
    @endcanany
    @can('hr.appraisal.manage')
    <a href="{{ route('school.appraisal-cycles.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'appraisal-cycles' ? 'active' : '' }}">
        <i class="fas fa-calendar-check mr-1"></i> Appraisal Cycles
    </a>
    <a href="{{ route('school.appraisal-criteria.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'appraisal-criteria' ? 'active' : '' }}">
        <i class="fas fa-tasks mr-1"></i> Criteria
    </a>
    @endcan
    @can('hr.staff.manage')
    <a href="{{ route('school.departments.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'departments' ? 'active' : '' }}">
        <i class="fas fa-sitemap mr-1"></i> Departments
    </a>
    <a href="{{ route('school.designations.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'designations' ? 'active' : '' }}">
        <i class="fas fa-id-badge mr-1"></i> Designations
    </a>
    <a href="{{ route('school.staff-id-card.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'id-card' ? 'active' : '' }}">
        <i class="fas fa-id-card mr-1"></i> ID Cards
    </a>
    @endcan
    @can('hr.payroll.manage')
    <a href="{{ route('school.hr-settings.index') }}" class="hr-tab {{ ($activeTab ?? '') == 'settings' ? 'active' : '' }}">
        <i class="fas fa-cog mr-1"></i> Settings
    </a>
    @endcan
</div>
<div class="dropdown hr-more" id="hrMore" style="display:none;">
    <a href="#" class="hr-tab hr-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="hrMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('hrTabs');
    var moreWrap = document.getElementById('hrMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.hr-more-btn') : null;
    var menu = document.getElementById('hrMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.hr-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .hr-tabs-wrap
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
