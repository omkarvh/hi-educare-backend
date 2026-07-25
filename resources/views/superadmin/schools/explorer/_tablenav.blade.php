{{-- phpMyAdmin-style table list sidebar. Expects $navTables (and optional $active). --}}
@isset($navTables)
<div class="dx-nav">
    <div class="dx-nav-head">
        <span><i class="fas fa-list"></i> Tables</span>
        <span>{{ count($navTables) }}</span>
    </div>
    <div class="dx-nav-search">
        <input type="text" class="form-control form-control-sm" id="dxNavSearch" placeholder="Filter tables…" autocomplete="off" onkeyup="dxNavFilter()">
    </div>
    <div class="dx-nav-list" id="dxNavList">
        @foreach($navTables as $t)
            <a href="{{ route('superadmin.schools.explorer.table', [$school->id, $t['table']]) }}"
               class="dx-nav-item {{ ($active ?? null) === $t['table'] ? 'active' : '' }}"
               data-name="{{ $t['table'] }}"
               title="{{ $t['table'] }} · {{ number_format($t['rows']) }} rows · {{ $t['category'] }}">
                <span class="dx-dot {{ $t['category'] }}"></span>
                <span class="dx-nav-name">{{ $t['table'] }}</span>
                <span class="dx-nav-count">{{ number_format($t['rows']) }}</span>
            </a>
        @endforeach
    </div>
</div>
<script>
function dxNavFilter() {
    var q = document.getElementById('dxNavSearch').value.toLowerCase();
    document.querySelectorAll('#dxNavList .dx-nav-item').forEach(function (a) {
        a.style.display = a.getAttribute('data-name').toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
}
</script>
@endisset
