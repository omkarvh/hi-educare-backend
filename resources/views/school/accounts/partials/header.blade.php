<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .acc-title-area, .acc-tabs, .acc-tab, .btn-acc-primary { font-family: 'Inter', sans-serif; }
    .acc-title-area { margin-bottom: 20px; }
    .acc-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .acc-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .acc-tabs-wrap { display: flex; align-items: stretch; border-bottom: 1px solid #e2e8f0; margin-bottom: 25px; }
    .acc-tabs { display: flex; flex-wrap: nowrap; align-items: stretch; gap: 0 18px; overflow: hidden; flex: 1 1 auto; min-width: 0; }
    .acc-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .acc-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .acc-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .acc-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .acc-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .acc-more .dropdown-item i { width: 18px; text-align: center; }

    .acc-tab { padding: 10px 5px; color: #64748b; font-weight: 500; text-decoration: none; position: relative; font-size: 0.9rem; white-space: nowrap; display: flex; align-items: center; }
    .acc-tab:hover { color: #0f172a; text-decoration: none; }
    .acc-tab.active { color: #0f172a; font-weight: 600; }
    .acc-tab.dropdown-toggle::after { vertical-align: middle; }
    .acc-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 2px; background-color: #0f172a; }
    .acc-tab.dropdown-toggle.active::after { display: none; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="acc-title-area">
        <h3>Accounts &amp; Bookkeeping</h3>
        <p>Track income, expenses, ledgers and hand audit-ready books to your accountant.</p>
    </div>
</div>

<!-- Tabs -->
<div class="acc-tabs-wrap">
<div class="acc-tabs" id="accTabs">
    @can('accounting.dashboard.view')
    <a href="{{ route('school.accounting.dashboard') }}" class="acc-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.accounting.guide') }}" class="acc-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('accounts.income.manage')
    <a href="{{ route('school.accounts.incomes.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'income' ? 'active' : '' }}">
        <i class="fas fa-arrow-down mr-1"></i> Income
    </a>
    @endcan
    @can('accounts.expense.manage')
    <a href="{{ route('school.accounts.expenses.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'expense' ? 'active' : '' }}">
        <i class="fas fa-arrow-up mr-1"></i> Expense
    </a>
    @endcan
    @can('accounting.day_book.view')
    <a href="{{ route('school.accounting.day-book.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'day-book' ? 'active' : '' }}">
        <i class="fas fa-book mr-1"></i> Day Book
    </a>
    @endcan
    @can('accounting.chart_of_accounts.view')
    <a href="{{ route('school.accounting.chart-of-accounts.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'coa' ? 'active' : '' }}">
        <i class="fas fa-sitemap mr-1"></i> Chart of Accounts
    </a>
    @endcan
    @can('accounts.income.manage')
    <a href="{{ route('school.accounts.income-heads.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'income-heads' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Income Heads
    </a>
    @endcan
    @can('accounts.expense.manage')
    <a href="{{ route('school.accounts.expense-heads.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'expense-heads' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Expense Heads
    </a>
    @endcan
    @can('fees.setup.manage')
    <a href="{{ route('school.bank-accounts.index') }}" class="acc-tab {{ ($activeTab ?? '') == 'bank-accounts' ? 'active' : '' }}">
        <i class="fas fa-university mr-1"></i> Bank Accounts
    </a>
    @endcan
</div>
<div class="dropdown acc-more" id="accMore" style="display:none;">
    <a href="#" class="acc-tab acc-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="accMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('accTabs');
    var moreWrap = document.getElementById('accMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.acc-more-btn') : null;
    var menu = document.getElementById('accMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.acc-tab'));

    function layout() {
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement;
        var wrapRight = parent.getBoundingClientRect().right;

        var last = items[items.length - 1];
        if (!last || last.getBoundingClientRect().right <= wrapRight) return;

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
