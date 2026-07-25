@extends('adminlte::page')
@section('title', 'Reports Hub')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Reports Hub</h3>
        <small class="text-muted">Finance, academics, attendance &amp; more — all reports in one place</small>
    </div>
</div>
@stop

@section('content')
@php
// Category tag colors (badge on each card).
$categoryColors = [
    'Finance' => ['text' => '#2563eb', 'bg' => '#eff6ff', 'border' => '#bfdbfe', 'icon' => 'fas fa-wallet'],
    'Academics' => ['text' => '#7c3aed', 'bg' => '#f5f3ff', 'border' => '#ddd6fe', 'icon' => 'fas fa-graduation-cap'],
    'Student Info' => ['text' => '#0284c7', 'bg' => '#f0f9ff', 'border' => '#bae6fd', 'icon' => 'fas fa-user-graduate'],
    'HR' => ['text' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a', 'icon' => 'fas fa-users-cog'],
    'Attendance' => ['text' => '#059669', 'bg' => '#ecfdf5', 'border' => '#a7f3d0', 'icon' => 'fas fa-calendar-check'],
    'Module Reports' => ['text' => '#db2777', 'bg' => '#fdf2f8', 'border' => '#fbcfe8', 'icon' => 'fas fa-cubes'],
];
$totalReports = !empty($reportTabs) ? collect($reportTabs)->sum(fn ($r) => count($r)) : 0;
@endphp

{{-- Toolbar: search + category filters (with counts) — mirrors the Templates library --}}
<div class="tpl-toolbar mb-3">
    <div class="input-group tpl-search">
        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
        <input type="text" id="reportSearchInput" class="form-control" placeholder="Search reports...">
    </div>
    <div class="tpl-pills" id="reportFilterTabs">
        <button type="button" class="tpl-pill report-filter-btn active" data-filter="all">
            All <span class="tpl-pill-count">{{ $totalReports }}</span>
        </button>
        @if(!empty($reportTabs))
            @foreach($reportTabs as $tabName => $reports)
                <button type="button" class="tpl-pill report-filter-btn" data-filter="{{ Str::slug($tabName) }}">
                    {{ $tabName }} <span class="tpl-pill-count">{{ count($reports) }}</span>
                </button>
            @endforeach
        @endif
    </div>
</div>

@if(!empty($reportTabs))
    <div class="row" id="reportsGrid">
        @foreach($reportTabs as $tabName => $reports)
            @php $catStyle = $categoryColors[$tabName] ?? ['text' => '#475569', 'bg' => '#f1f5f9', 'border' => '#e2e8f0', 'icon' => 'fas fa-tag']; @endphp
            @foreach($reports as $report)
                <div class="col-xl-3 col-lg-4 col-md-6 mb-4 report-card-item" data-category="{{ Str::slug($tabName) }}">
                    <div class="app-card">
                        <div class="app-icon-container {{ $report['color'] ?? 'bg-secondary' }}">
                            <i class="{{ $report['icon'] }}"></i>
                        </div>
                        <h4 class="app-title report-title">{{ $report['text'] }}</h4>
                        <p class="app-desc report-desc">{{ $report['desc'] ?? 'No description provided.' }}</p>

                        <div class="app-meta">
                            <span class="app-badge" style="color: {{ $catStyle['text'] }}; background-color: {{ $catStyle['bg'] }}; border-color: {{ $catStyle['border'] }}">
                                <i class="{{ $catStyle['icon'] }} mr-1"></i> {{ $tabName }}
                            </span>
                        </div>

                        <a href="{{ route($report['route']) }}" class="app-action-btn">
                            <i class="fas fa-arrow-right mr-1"></i> Open Report
                        </a>
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>

    <div class="text-center py-5" id="noResultsMessage" style="display: none;">
        <i class="fas fa-search fa-3x text-muted mb-3 d-block"></i>
        <h5 class="text-muted">No reports match your search</h5>
        <p class="text-muted">Try a different keyword or category.</p>
    </div>
@else
    <div class="alert alert-info mt-4">
        <i class="fas fa-info-circle mr-1"></i> No reports are available for your current role.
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

    /* ---- Report cards — calm hover: shadow + border only ---- */
    .app-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.5rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        border: 1px solid var(--tpl-border);
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .app-card:hover {
        border-color: var(--tpl-primary-border);
        box-shadow: 0 6px 20px rgba(17,24,39,.08);
    }

    .app-icon-container {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: #fff;
        margin: 0 auto 1.25rem auto;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    /* Premium gradients for icons */
    .app-icon-container.bg-primary { background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important; }
    .app-icon-container.bg-success { background: linear-gradient(135deg, #10b981, #047857) !important; }
    .app-icon-container.bg-info { background: linear-gradient(135deg, #0ea5e9, #0369a1) !important; }
    .app-icon-container.bg-warning { background: linear-gradient(135deg, #f59e0b, #b45309) !important; }
    .app-icon-container.bg-danger { background: linear-gradient(135deg, #ef4444, #b91c1c) !important; }
    .app-icon-container.bg-purple { background: linear-gradient(135deg, #8b5cf6, #6d28d9) !important; }
    .app-icon-container.bg-teal { background: linear-gradient(135deg, #14b8a6, #0f766e) !important; }
    .app-icon-container.bg-olive { background: linear-gradient(135deg, #84cc16, #4d7c0f) !important; }
    .app-icon-container.bg-maroon { background: linear-gradient(135deg, #be123c, #881337) !important; }
    .app-icon-container.bg-orange { background: linear-gradient(135deg, #f97316, #c2410c) !important; }
    .app-icon-container.bg-navy { background: linear-gradient(135deg, #1e3a8a, #172554) !important; }
    .app-icon-container.bg-indigo { background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary-deep)) !important; }
    .app-icon-container.bg-lightblue { background: linear-gradient(135deg, #38bdf8, #0284c7) !important; }
    .app-icon-container.bg-fuchsia { background: linear-gradient(135deg, #d946ef, #a21caf) !important; }
    .app-icon-container.bg-gradient-navy { background: linear-gradient(135deg, #0f172a, #020617) !important; }
    .app-icon-container.bg-gradient-success { background: linear-gradient(135deg, #22c55e, #14532d) !important; }

    .app-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #1e293b;
        text-align: center;
        margin-bottom: 0.5rem;
    }

    .app-desc {
        font-size: 0.875rem;
        color: #64748b;
        text-align: center;
        flex-grow: 1;
        line-height: 1.4;
        margin-bottom: 1.5rem;
    }

    .app-meta {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        margin-bottom: 1.25rem;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .app-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
    }

    /* Card button — quiet ghost by default; the indigo accent only appears
       on hover so a grid of 41 cards doesn't shout. Mirrors the Apps Center. */
    .app-action-btn {
        display: block;
        width: 100%;
        padding: 8px 10px;
        border-radius: 8px;
        background: #fff;
        color: #4b5563;
        font-weight: 600;
        font-size: 13.5px;
        text-align: center;
        text-decoration: none;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
        border: 1px solid #d1d5db;
        cursor: pointer;
    }

    .app-action-btn:hover,
    .app-card:hover .app-action-btn {
        background: var(--tpl-primary-soft);
        border-color: var(--tpl-primary);
        color: var(--tpl-primary);
        text-decoration: none;
    }

    .hidden-card {
        display: none !important;
    }
</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('reportSearchInput');
    const filterBtns = document.querySelectorAll('.report-filter-btn');
    const reportCards = document.querySelectorAll('.report-card-item');
    const noResultsMsg = document.getElementById('noResultsMessage');

    let currentFilter = 'all';
    let searchQuery = '';

    function filterReports() {
        let visibleCount = 0;

        reportCards.forEach(card => {
            const title = card.querySelector('.report-title').innerText.toLowerCase();
            const desc = card.querySelector('.report-desc').innerText.toLowerCase();
            const category = card.getAttribute('data-category');

            const matchesSearch = title.includes(searchQuery) || desc.includes(searchQuery);
            const matchesFilter = currentFilter === 'all' || category === currentFilter;

            if (matchesSearch && matchesFilter) {
                card.classList.remove('hidden-card');
                visibleCount++;
            } else {
                card.classList.add('hidden-card');
            }
        });

        if (noResultsMsg) {
            noResultsMsg.style.display = (visibleCount === 0 && reportCards.length > 0) ? 'block' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            searchQuery = e.target.value.toLowerCase();
            filterReports();
        });
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            filterReports();
        });
    });
});
</script>
@stop
