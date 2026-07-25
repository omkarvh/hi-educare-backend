@props([
    'title' => '',
    'count' => null,
    'addUrl' => null,
    'addLabel' => 'Add new',
    'tabs' => [],
    'activeTab' => 'all',
    'tabParam' => 'status',
    'filters' => [],
    'searchName' => 'search',
    'searchValue' => '',
    'searchPlaceholder' => 'Search…',
    'paginator' => null,
])

{{--
    Reusable list-page shell (header + tabs + filter toolbar + desktop/mobile slots + pagination + FAB).
    ALL styles are namespaced under `.list-shell` and pushed once, so they cannot affect any other component.
    Slots: `desktop` (table), `mobile` (cards). Filters/search submit as one GET form (server-side).
--}}
@once
@push('css')
<style>
    .list-shell { position: relative; }
    .list-shell .ls-header { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px; flex-wrap:wrap; }
    .list-shell .ls-title-wrap { display:flex; align-items:baseline; gap:8px; min-width:0; }
    .list-shell .ls-title { font-size:1.5rem; margin:0; font-weight:600; }
    .list-shell .ls-count { font-size:12px; color:#adb5bd; white-space:nowrap; }
    .list-shell .ls-header-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

    .list-shell .ls-tabs { display:flex; gap:4px; overflow-x:auto; border-bottom:1px solid rgba(0,0,0,.08); margin-bottom:14px; -webkit-overflow-scrolling:touch; }
    .list-shell .ls-tab { flex:0 0 auto; padding:9px 12px; font-size:13px; color:#6c757d; border-bottom:2px solid transparent; white-space:nowrap; text-decoration:none; }
    .list-shell .ls-tab:hover { color:#343a40; }
    .list-shell .ls-tab.on { color:#17a2b8; font-weight:600; border-bottom-color:#17a2b8; }
    .list-shell .ls-tab-n { font-size:11px; color:#adb5bd; margin-left:5px; }
    .list-shell .ls-tab.on .ls-tab-n { color:#17a2b8; }

    .list-shell .ls-toolbar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:16px; }
    .list-shell .ls-search { flex:1; min-width:170px; display:flex; align-items:center; gap:8px; border:1px solid #ced4da; border-radius:8px; padding:0 10px; background:#fff; }
    .list-shell .ls-search i { color:#adb5bd; font-size:13px; }
    .list-shell .ls-search input { border:0; outline:0; padding:8px 0; width:100%; font-size:13px; background:transparent; }
    .list-shell .ls-select { border:1px solid #ced4da; border-radius:8px; padding:7px 10px; font-size:13px; color:#495057; background:#fff; max-width:180px; }
    .list-shell .ls-apply { border:1px solid #17a2b8; background:#17a2b8; color:#fff; border-radius:8px; padding:7px 14px; font-size:13px; cursor:pointer; }
    .list-shell .ls-apply:hover { background:#138496; }

    .list-shell .ls-pagination { margin-top:14px; display:flex; justify-content:center; }
    .list-shell .ls-pagination .pagination { margin-bottom:0; }

    /* Mobile floating action button */
    .list-shell .ls-fab { position:fixed; right:18px; bottom:18px; width:52px; height:52px; border-radius:50%; background:#007bff; color:#fff; display:flex; align-items:center; justify-content:center; font-size:22px; box-shadow:0 4px 14px rgba(0,0,0,.25); z-index:1030; text-decoration:none; }
    .list-shell .ls-fab:hover { color:#fff; background:#0069d9; }

    @media (max-width: 767.98px) {
        .list-shell .ls-title { font-size:1.3rem; }
        .list-shell .ls-select { flex:1 1 45%; max-width:none; }
    }
</style>
@endpush
@endonce
<x-list.styles />

<div class="list-shell">
    <div class="ls-header">
        <div class="ls-title-wrap">
            <h1 class="ls-title">{{ $title }}</h1>
            @isset($count)<span class="ls-count">{{ $count }} total</span>@endisset
        </div>
        <div class="ls-header-actions">
            @isset($actions){{ $actions }}@endisset
            @if($addUrl)
                <a href="{{ $addUrl }}" class="btn btn-primary btn-sm shadow-sm ls-add d-none d-md-inline-block">
                    <i class="fas fa-plus-circle mr-1"></i> {{ $addLabel }}
                </a>
            @endif
        </div>
    </div>

    @if(count($tabs))
        <div class="ls-tabs">
            @foreach($tabs as $tab)
                @php
                    $val = (string)($tab['value'] ?? 'all');
                    $isActive = $val === (string)$activeTab;
                    $url = request()->fullUrlWithQuery([$tabParam => $val, 'page' => null]);
                @endphp
                <a href="{{ $url }}" class="ls-tab {{ $isActive ? 'on' : '' }}">
                    {{ $tab['label'] }}
                    @isset($tab['count'])<span class="ls-tab-n">{{ $tab['count'] }}</span>@endisset
                </a>
            @endforeach
        </div>
    @endif

    <form method="GET" class="ls-toolbar">
        <input type="hidden" name="{{ $tabParam }}" value="{{ $activeTab }}">
        <label class="ls-search mb-0">
            <i class="fas fa-search"></i>
            <input type="text" name="{{ $searchName }}" value="{{ $searchValue }}" placeholder="{{ $searchPlaceholder }}" autocomplete="off">
        </label>
        @foreach($filters as $f)
            <select name="{{ $f['name'] }}" class="ls-select" onchange="this.form.submit()">
                <option value="">{{ $f['label'] }}</option>
                @foreach(($f['options'] ?? []) as $val => $label)
                    <option value="{{ $val }}" @selected((string)($f['selected'] ?? '') === (string)$val)>{{ $label }}</option>
                @endforeach
            </select>
        @endforeach
        <button type="submit" class="ls-apply"><i class="fas fa-search d-md-none"></i><span class="d-none d-md-inline">Search</span></button>
    </form>

    @isset($desktop)
        <div class="d-none d-md-block">{{ $desktop }}</div>
    @endisset

    @isset($mobile)
        <div class="d-md-none">{{ $mobile }}</div>
    @endisset

    @if($paginator && $paginator->hasPages())
        <div class="ls-pagination">{{ $paginator->onEachSide(1)->links() }}</div>
    @endif

    @if($addUrl)
        <a href="{{ $addUrl }}" class="ls-fab d-md-none" aria-label="{{ $addLabel }}"><i class="fas fa-plus"></i></a>
    @endif
</div>
