@extends('adminlte::page')

@section('title', 'Apps Center')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Apps Center</h3>
        <small class="text-muted">Power tools for your school — generate, analyze &amp; automate</small>
    </div>
</div>
@stop

@section('content')

{{-- Toolbar: search + category filters (with counts) — mirrors the Templates library --}}
<div class="tpl-toolbar mb-3">
    <div class="input-group tpl-search">
        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
        <input type="text" id="apps-search" class="form-control" placeholder="Search tools...">
    </div>
    <div class="tpl-pills">
        <button type="button" class="tpl-pill apps-filter-btn {{ !$category || $category === 'all' ? 'active' : '' }}" data-category="all">
            All <span class="tpl-pill-count">{{ $tools->count() }}</span>
        </button>
        @foreach($categories as $key => $cat)
            <button type="button" class="tpl-pill apps-filter-btn {{ $category === $key ? 'active' : '' }}" data-category="{{ $key }}">
                <i class="{{ $cat['icon'] }} mr-1"></i>{{ $cat['name'] }} <span class="tpl-pill-count">{{ $tools->where('category', $key)->count() }}</span>
            </button>
        @endforeach
    </div>
</div>

{{-- Tools Grid --}}
@if($tools->isEmpty())
    <div class="text-center py-5">
        <i class="fas fa-box-open fa-4x text-muted mb-3 d-block"></i>
        <h5 class="text-muted">No tools available yet</h5>
        <p class="text-muted">Check back later for new tools.</p>
    </div>
@else
    <div class="row" id="apps-grid">
        @foreach($tools as $tool)
            @include('apps.center._tool-card', ['tool' => $tool])
        @endforeach
    </div>
    <div class="text-center py-5" id="apps-no-match" style="display:none;">
        <i class="fas fa-search fa-3x text-muted mb-3 d-block"></i>
        <h5 class="text-muted">No tools match your search</h5>
        <p class="text-muted">Try a different keyword or category.</p>
    </div>
@endif

@stop

@section('css')
<style>
    /* ---- Toolbar (mirrors the Templates library) ---- */
    .tpl-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 10px 12px;
    }
    .tpl-search { max-width: 300px; }
    .tpl-search .input-group-text { background: #fff; border-right: none; color: #9ca3af; border-radius: 8px 0 0 8px; }
    .tpl-search .form-control { border-left: none; border-radius: 0 8px 8px 0; }
    .tpl-search .form-control:focus { box-shadow: none; border-color: #ced4da; }
    .tpl-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .tpl-pill {
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: #4b5563;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 13px;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .tpl-pill:hover { background: #f3f4f6; }
    .tpl-pill.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }
    .tpl-pill-count {
        display: inline-block;
        background: rgba(0,0,0,.08);
        border-radius: 999px;
        padding: 0 7px;
        font-size: 11px;
        margin-left: 4px;
    }
    .tpl-pill.active .tpl-pill-count { background: rgba(255,255,255,.22); }

    /* ---- Tool cards — calm hover: shadow + border only ---- */
    .app-tool-card {
        border: 1px solid var(--tpl-border);
        border-radius: 12px;
        background: #fff;
        box-shadow: none;
        transition: box-shadow .18s ease, border-color .18s ease;
        overflow: hidden;
        position: relative;
    }
    .app-tool-card:hover {
        border-color: var(--tpl-primary-border);
        box-shadow: 0 6px 20px rgba(17,24,39,.08);
    }
    .app-tool-card.is-coming-soon { opacity: 0.7; }

    /* Card icon */
    .app-icon-wrap {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        position: relative;
    }
    .app-icon-wrap i {
        font-size: 28px;
        color: #fff;
        position: relative;
        z-index: 1;
    }

    /* Card button — quiet ghost by default; the indigo accent only appears
       on hover so a grid of 15 cards doesn't shout (eye-strain feedback). */
    .app-btn-open {
        display: block;
        width: 100%;
        padding: 8px 10px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 13.5px;
        text-align: center;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
        border: 1px solid transparent;
        cursor: pointer;
    }
    .app-btn-open.btn-active {
        background: #fff;
        color: #4b5563;
        border-color: #d1d5db;
    }
    .app-btn-open.btn-active:hover,
    .app-tool-card:hover .app-btn-open.btn-active {
        background: var(--tpl-primary-soft);
        border-color: var(--tpl-primary);
        color: var(--tpl-primary);
        text-decoration: none;
    }
    .app-btn-open.btn-soon {
        background: #f9fafb;
        color: #9ca3af;
        border-color: #f1f3f5;
        cursor: default;
    }

    /* Status badge */
    .app-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.3px;
    }
    .app-status-badge.badge-new {
        background: linear-gradient(135deg, #ff6b35, #f72585);
        color: #fff;
    }
    .app-status-badge.badge-coming {
        background: #e9ecef;
        color: #868e96;
    }
    .app-status-badge.badge-beta {
        background: linear-gradient(135deg, #7209b7, #560bad);
        color: #fff;
    }

    /* Category tag */
    .app-cat-tag {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 500;
        border: 1px solid;
        transition: background 0.2s;
    }
</style>
@stop

@section('js')
<script>
$(function() {
    var activeCategory = 'all';

    function applyFilters() {
        var search = ($('#apps-search').val() || '').toLowerCase();
        var visible = 0;
        $('#apps-grid .app-card-wrapper').each(function() {
            var $w = $(this);
            var matchesCat = activeCategory === 'all' || $w.data('category') === activeCategory;
            var text = ($w.data('name') + ' ' + $w.data('desc')).toLowerCase();
            var matchesSearch = !search || text.indexOf(search) > -1;
            var show = matchesCat && matchesSearch;
            $w.toggle(show);
            if (show) visible++;
        });
        $('#apps-no-match').toggle(visible === 0);
    }

    $('.apps-filter-btn').on('click', function() {
        $('.apps-filter-btn').removeClass('active');
        $(this).addClass('active');
        activeCategory = $(this).data('category');
        applyFilters();
    });

    $('#apps-search').on('keyup', applyFilters);

    // Deep links (?category=...) pre-select a pill server-side; apply it now.
    activeCategory = $('.apps-filter-btn.active').data('category') || 'all';
    if (activeCategory !== 'all') applyFilters();
});
</script>
@stop
