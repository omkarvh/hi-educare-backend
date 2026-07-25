<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .inv-title-area, .inv-tabs, .inv-tab, .btn-inv-primary, .btn-inv-outline {
        font-family: 'Inter', sans-serif;
    }

    .inv-title-area { margin-bottom: 20px; }
    .inv-title-area h3 { font-weight: 700; color: #0f172a; font-size: 1.5rem; }
    .inv-title-area p { color: #64748b; font-size: 0.9rem; margin-bottom: 0; }

    .inv-tabs-wrap {
        display: flex;
        align-items: stretch;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    .inv-tabs {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 0 18px;
        overflow: hidden;
        flex: 1 1 auto;
        min-width: 0;
    }
    .inv-more { flex: 0 0 auto; display: flex; align-items: stretch; }
    .inv-more .dropdown-menu { border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); border: 1px solid #e2e8f0; }
    .inv-more .dropdown-item { font-family: 'Inter', sans-serif; font-size: 0.88rem; color: #334155; padding: 8px 16px; }
    .inv-more .dropdown-item:hover { background: #f1f5f9; color: #0f172a; }
    .inv-more .dropdown-item.active { background: #0f172a; color: #fff; }
    .inv-more .dropdown-item i { width: 18px; text-align: center; }

    .inv-tab {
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
    .inv-tab.dropdown-toggle::after { vertical-align: middle; }
    .inv-tab.dropdown-toggle.active::after { display: none; }
    .inv-tab:hover { color: #0f172a; text-decoration: none; }
    .inv-tab.active { color: #0f172a; font-weight: 600; }
    .inv-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px; left: 0; right: 0;
        height: 2px;
        background-color: #0f172a;
    }

    .btn-inv-primary {
        background-color: #f59e0b;
        border-color: #f59e0b;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-inv-primary:hover { background-color: #d97706; border-color: #d97706; color: #fff; }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="inv-title-area">
        <h3>Inventory &amp; Stock</h3>
        <p>Track items, stock levels, expiry, issuance, and suppliers across the school.</p>
    </div>
    <div>
        @if(($activeTab ?? '') == 'items')
            @can('inventory.items.manage')
            <a href="{{ route('school.inventory.items.create') }}" class="btn btn-inv-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Add Item</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'suppliers')
            @can('inventory.suppliers.manage')
            <a href="{{ route('school.inventory.suppliers.create') }}" class="btn btn-inv-primary"><i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">Add Supplier</span></a>
            @endcan
        @elseif(($activeTab ?? '') == 'stock')
            @can('inventory.issues.manage')
            <a href="{{ route('school.inventory.issues.index') }}" class="btn btn-inv-primary"><i class="fas fa-share-square mr-1"></i> <span class="d-none d-md-inline">Issue Item</span></a>
            @endcan
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="inv-tabs-wrap">
<div class="inv-tabs" id="invTabs">
    @can('inventory.dashboard.view')
    <a href="{{ route('school.inventory.dashboard') }}" class="inv-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.inventory.guide') }}" class="inv-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('inventory.items.manage')
    <a href="{{ route('school.inventory.items.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'items' ? 'active' : '' }}">
        <i class="fas fa-boxes mr-1"></i> Items
    </a>
    <a href="{{ route('school.inventory.categories.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'categories' ? 'active' : '' }}">
        <i class="fas fa-tags mr-1"></i> Categories
    </a>
    @endcan
    @can('inventory.stock.manage')
    <a href="{{ route('school.inventory.stock.create') }}" class="inv-tab {{ ($activeTab ?? '') == 'stock' ? 'active' : '' }}">
        <i class="fas fa-plus-square mr-1"></i> Add Stock
    </a>
    <a href="{{ route('school.inventory.adjustments.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'adjustments' ? 'active' : '' }}">
        <i class="fas fa-sliders-h mr-1"></i> Adjustments
    </a>
    @endcan
    @can('inventory.issues.manage')
    <a href="{{ route('school.inventory.issues.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'issues' ? 'active' : '' }}">
        <i class="fas fa-share-square mr-1"></i> Issue / Return
    </a>
    @endcan
    @can('inventory.sales.manage')
    <a href="{{ route('school.inventory.sales.create') }}" class="inv-tab {{ ($activeTab ?? '') == 'pos' ? 'active' : '' }}">
        <i class="fas fa-cash-register mr-1"></i> Point of Sale
    </a>
    <a href="{{ route('school.inventory.sales.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'sales' ? 'active' : '' }}">
        <i class="fas fa-receipt mr-1"></i> Sales
    </a>
    <a href="{{ route('school.inventory.vendor-collections') }}" class="inv-tab {{ ($activeTab ?? '') == 'vendor-collections' ? 'active' : '' }}">
        <i class="fas fa-handshake mr-1"></i> Vendor Collections
    </a>
    @endcan
    @can('inventory.purchase.manage')
    <a href="{{ route('school.inventory.purchase-orders.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'purchase-orders' ? 'active' : '' }}">
        <i class="fas fa-file-invoice mr-1"></i> Purchase Orders
    </a>
    <a href="{{ route('school.inventory.grns.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'grns' ? 'active' : '' }}">
        <i class="fas fa-dolly mr-1"></i> Goods Receipts
    </a>
    <a href="{{ route('school.inventory.supplier-payments.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'supplier-payments' ? 'active' : '' }}">
        <i class="fas fa-money-check-alt mr-1"></i> Supplier Payments
    </a>
    @endcan
    @can('inventory.suppliers.manage')
    <a href="{{ route('school.inventory.suppliers.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'suppliers' ? 'active' : '' }}">
        <i class="fas fa-truck mr-1"></i> Suppliers
    </a>
    @endcan
    @can('inventory.reports.view')
    <a href="{{ route('school.inventory.reports.index') }}" class="inv-tab {{ ($activeTab ?? '') == 'reports' ? 'active' : '' }}">
        <i class="fas fa-chart-bar mr-1"></i> Reports
    </a>
    @endcan
</div>
<div class="dropdown inv-more" id="invMore" style="display:none;">
    <a href="#" class="inv-tab inv-more-btn dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-ellipsis-h mr-1"></i> More Menu
    </a>
    <div class="dropdown-menu dropdown-menu-right" id="invMoreMenu"></div>
</div>
</div>

<script>
(function () {
    var wrap = document.getElementById('invTabs');
    var moreWrap = document.getElementById('invMore');
    var moreBtn = moreWrap ? moreWrap.querySelector('.inv-more-btn') : null;
    var menu = document.getElementById('invMoreMenu');
    if (!wrap || !moreWrap || !menu) return;

    var items = Array.prototype.slice.call(wrap.querySelectorAll('.inv-tab'));

    function layout() {
        // Reset: show every tab, clear the dropdown.
        items.forEach(function (el) { el.style.display = ''; });
        menu.innerHTML = '';
        moreWrap.style.display = 'none';
        moreBtn.classList.remove('active');

        var parent = wrap.parentElement; // .inv-tabs-wrap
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
