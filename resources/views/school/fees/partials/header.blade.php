<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .ff-title-area, .ff-tabs, .ff-tab, .btn-ff-primary {
        font-family: 'Inter', sans-serif;
    }

    .ff-title-area { margin-bottom: 20px; }
    .ff-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .ff-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .ff-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    .ff-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .ff-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .ff-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .ff-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .ff-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .ff-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .ff-more .dropdown-item i { width: 18px; text-align: center; }

    .ff-tab {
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
    .ff-tab:hover { color: #0f172a; text-decoration: none; }
    .ff-tab.active { color: #0f172a; font-weight: 600; }
    .ff-tab.dropdown-toggle::after { vertical-align: middle; }
    .ff-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    .ff-tab.dropdown-toggle.active::after { display: none; }

    .btn-ff-primary {
        background-color: var(--tpl-primary);
        border-color: var(--tpl-primary);
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-ff-primary:hover { background-color: var(--tpl-primary-deep); border-color: var(--tpl-primary-deep); color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="ff-title-area">
        <h3>Finance & Fees</h3>
        <p>Manage fee types, groups, collection, challans, and reports across the school.</p>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
        @can('fees.setup.manage')
        {{-- Opens the Quick Fee Setup slide-in drawer (no page leave). --}}
        <button type="button" class="btn tpl-btn-ghost" data-fsw-open>
            <i class="fas fa-magic mr-1"></i> <span class="d-none d-md-inline">Quick Setup</span>
        </button>
        @endcan
        @if(in_array(($activeTab ?? ''), ['dashboard', 'due-fees']))
            @can('fees.collection.manage')
            <a href="{{ route('school.collect-fees.index') }}" class="btn btn-ff-primary"><i class="fas fa-hand-holding-usd mr-1"></i> <span class="d-none d-md-inline">Collect Fees</span></a>
            @endcan
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="ff-tabs-wrap">
<div class="ff-tabs" id="ffTabs">
    @can('fees.dashboard.view')
    <a href="{{ route('school.fees-dashboard.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.fees-dashboard.guide') }}" class="ff-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('fees.collection.manage')
    <a href="{{ route('school.collect-fees.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'collect-fees' ? 'active' : '' }}">
        <i class="fas fa-hand-holding-usd mr-1"></i> Collect Fees
    </a>
    @endcan
    @can('fees.due.view')
    <a href="{{ route('school.due-fees.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'due-fees' ? 'active' : '' }}">
        <i class="fas fa-file-invoice-dollar mr-1"></i> Search Due Fees
    </a>
    @endcan
    @can('fees.collection.manage')
    <a href="{{ route('school.transactions.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'transactions' ? 'active' : '' }}">
        <i class="fas fa-exchange-alt mr-1"></i> All Transactions
    </a>
    <a href="{{ route('school.online-payments.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'online-payments' ? 'active' : '' }}">
        <i class="fas fa-globe mr-1"></i> Online Transactions
    </a>
    <a href="{{ route('school.fee-challans.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'fee-challans' ? 'active' : '' }}">
        <i class="fas fa-file-alt mr-1"></i> Fee Challans
    </a>
    @endcan
    @can('fees.assign.manage')
    <a href="{{ route('school.assign-fees.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'assign-fees' ? 'active' : '' }}">
        <i class="fas fa-user-tag mr-1"></i> Assign Fees
    </a>
    @endcan
    @can('fees.collection.manage')
    <a href="{{ route('school.fees-carry-forward.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'carry-forward' ? 'active' : '' }}">
        <i class="fas fa-forward mr-1"></i> Fees Carry Forward
    </a>
    @endcan
    @can('fees.setup.manage')
    <a href="{{ route('school.fee-groups.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'fee-groups' ? 'active' : '' }}">
        <i class="fas fa-layer-group mr-1"></i> Fee Groups
    </a>
    <a href="{{ route('school.fee-discounts.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'fee-discounts' ? 'active' : '' }}">
        <i class="fas fa-percent mr-1"></i> Fees Discount
    </a>
    <a href="{{ route('school.fee-types.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'fee-types' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Fee Types
    </a>
    @endcan
    @can('fees.collection.manage')
    <a href="{{ route('school.due-slips.index') }}" class="ff-tab {{ ($activeTab ?? '') == 'due-slips' ? 'active' : '' }}">
        <i class="fas fa-file-invoice mr-1"></i> Generate Due Slip
    </a>
    <a href="{{ route('school.due-slips.history') }}" class="ff-tab {{ ($activeTab ?? '') == 'due-slip-history' ? 'active' : '' }}">
        <i class="fas fa-history mr-1"></i> Due Slip History
    </a>
    @endcan
</div>
<div class="dropdown ff-more" id="ffMore" style="display:none;">
    <a href="#" class="ff-tab ff-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="ffMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('ffTabs');
    var moreWrap = document.getElementById('ffMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.ff-more-btn') : null;
    var menu = document.getElementById('ffMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.ff-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .ff-tabs-wrap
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


@can('fees.setup.manage')
{{-- Quick Fee Setup slide-in drawer, available from the button above. --}}
@include('school.fees.setup-wizard._drawer')
@endcan
