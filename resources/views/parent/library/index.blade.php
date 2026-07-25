@extends('adminlte::page')

@section('title', 'Library')

@section('content_header')
@stop

@section('css')
<style>
    /* ── Parent Library (plib-*) — built on the tpl design language ── */

    /* Hero */
    .plib-hero {
        background: var(--tpl-grad);
        border-radius: var(--tpl-radius);
        padding: 24px 28px;
        color: #fff;
        position: relative;
        overflow: hidden;
        margin-bottom: 18px;
        box-shadow: 0 8px 24px var(--tpl-primary-shadow);
    }
    .plib-hero::before {
        content: '';
        position: absolute;
        right: -30px; top: -30px;
        width: 180px; height: 180px;
        background: rgba(255, 255, 255, .06);
        border-radius: 50%;
    }
    .plib-hero h2 { font-size: 1.5rem; font-weight: 700; margin: 0 0 4px; }
    .plib-hero p { opacity: .75; margin: 0; font-size: .88rem; }
    .plib-stats-row { display: flex; gap: 12px; margin-top: 16px; flex-wrap: wrap; }
    .plib-stat-chip {
        background: rgba(255, 255, 255, .14);
        border-radius: var(--tpl-radius-sm);
        padding: 10px 18px;
        min-width: 95px;
        text-align: center;
    }
    .plib-stat-chip.is-alert { background: rgba(220, 38, 38, .38); }
    .plib-stat-chip .num { font-size: 1.4rem; font-weight: 700; display: block; line-height: 1.2; }
    .plib-stat-chip .lbl { font-size: .7rem; opacity: .8; text-transform: uppercase; letter-spacing: .5px; }

    /* Search bar */
    .plib-search { padding: 14px 16px; margin-bottom: 18px; }
    .plib-search select.form-control { max-width: 200px; }

    /* Section headings */
    .plib-sec {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 15px;
        font-weight: 700;
        color: var(--tpl-text);
        margin-bottom: 12px;
    }
    .plib-sec i { color: var(--tpl-primary); font-size: .9rem; }

    /* ── Book cards ── */
    .plib-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 168px), 1fr));
        gap: 14px;
    }
    .plib-book-link { display: block; color: inherit; }
    .plib-book-link:hover, .plib-book-link:focus { text-decoration: none; color: inherit; }
    .plib-book-link:focus-visible .plib-book-card {
        border-color: var(--tpl-primary);
        box-shadow: 0 0 0 3px var(--tpl-primary-focus);
    }
    .plib-book-card { height: 100%; display: flex; flex-direction: column; }

    .plib-cover-wrap {
        position: relative;
        width: 100%;
        padding-top: 140%; /* 5:7, standard book ratio */
        background: var(--tpl-primary-soft);
        overflow: hidden;
    }
    .plib-cover-wrap img {
        position: absolute;
        inset: 0;
        width: 100%; height: 100%;
        object-fit: contain;
        padding: 8px;
        background: var(--tpl-bg-soft);
    }
    /* Decorative cover art for books with no image — deliberately a varied
       palette (not the panel accent) so a shelf of placeholders stays readable. */
    .plib-cover-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: 800;
        color: rgba(255, 255, 255, .85);
        text-shadow: 0 2px 8px rgba(0, 0, 0, .15);
    }
    .plib-cover-c1 { background: linear-gradient(135deg, #667eea, #764ba2); }
    .plib-cover-c2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .plib-cover-c3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .plib-cover-c4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .plib-cover-c5 { background: linear-gradient(135deg, #fa709a, #fee140); }
    .plib-cover-c6 { background: linear-gradient(135deg, #a18cd1, #fbc2eb); }

    .plib-type-badge {
        position: absolute;
        top: 8px; left: 8px;
        z-index: 2;
        box-shadow: 0 1px 4px rgba(17, 24, 39, .15);
    }

    .plib-book-body { padding: 11px 12px 12px; flex: 1 1 auto; display: flex; flex-direction: column; }
    .plib-book-title {
        font-weight: 700;
        font-size: .85rem;
        line-height: 1.3;
        color: var(--tpl-text);
        margin: 0 0 3px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .plib-book-author { font-size: .75rem; color: var(--tpl-text-3); margin: 0 0 8px; }
    .plib-book-meta {
        margin-top: auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
    }
    .plib-ebook-btn {
        align-self: flex-start;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: .7rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: var(--tpl-radius-sm);
        background: var(--tpl-blue-soft);
        color: var(--tpl-blue);
    }

    /* ── Currently issued rows ── */
    .plib-issued {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 14px;
    }
    .plib-issued-cover {
        width: 45px; height: 65px;
        object-fit: cover;
        border-radius: var(--tpl-radius-sm);
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(17, 24, 39, .15);
    }
    .plib-issued-fallback {
        width: 45px; height: 65px;
        border-radius: var(--tpl-radius-sm);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.3rem;
        color: #fff;
        flex-shrink: 0;
        background: var(--tpl-grad);
    }
    .plib-issued-info { flex: 1 1 auto; min-width: 0; }
    .plib-issued-title {
        font-weight: 700;
        font-size: .88rem;
        margin: 0 0 3px;
        color: var(--tpl-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .plib-issued-dates { font-size: .75rem; color: var(--tpl-text-3); }
    .plib-issued-dates i { color: var(--tpl-text-muted); }

    /* Category pills */
    .plib-cats { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
</style>
@stop

@section('content')
{{-- Hero --}}
<div class="plib-hero">
    <h2><i class="fas fa-book-open mr-2"></i> School Library</h2>
    <p>Discover books, track your reading, and explore the catalog</p>
    <div class="plib-stats-row">
        <div class="plib-stat-chip">
            <span class="num">{{ $currentCount }}</span>
            <span class="lbl">Issued</span>
        </div>
        <div class="plib-stat-chip {{ $overdueCount > 0 ? 'is-alert' : '' }}">
            <span class="num">{{ $overdueCount }}</span>
            <span class="lbl">Overdue</span>
        </div>
        <div class="plib-stat-chip">
            <span class="num">{{ $totalBorrowed }}</span>
            <span class="lbl">Total Read</span>
        </div>
    </div>
</div>

{{-- Search --}}
<div class="tpl-card no-hover tpl-form plib-search">
    <form action="{{ route('parent.library.index') }}" method="GET">
        <div class="d-flex align-items-center" style="gap:10px; flex-wrap:wrap;">
            <select name="category" class="form-control">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ $categoryFilter == $cat->id ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->books_count }})</option>
                @endforeach
            </select>
            <input type="text" name="search" class="form-control" style="flex:1; min-width:200px;" placeholder="Search title, author or ISBN..." value="{{ $searchTerm }}">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Search</button>
        </div>
    </form>
</div>

{{-- Currently issued --}}
@if($currentlyIssued->count() > 0)
<div class="plib-sec"><i class="fas fa-hand-holding-heart"></i> Your Issued Books</div>
<div class="row mb-3">
    @foreach($currentlyIssued as $issue)
    <div class="col-lg-6 mb-2">
        <div class="tpl-card no-hover plib-issued">
            @php $coverUrl = $issue->book->cover_url ?? ''; @endphp
            @if($coverUrl && !str_contains($coverUrl, 'ui-avatars'))
                <img src="{{ $coverUrl }}" alt="" class="plib-issued-cover">
            @else
                <div class="plib-issued-fallback">{{ strtoupper(substr($issue->book->title ?? 'B', 0, 1)) }}</div>
            @endif

            <div class="plib-issued-info">
                <p class="plib-issued-title">{{ $issue->book->title ?? 'Unknown Book' }}</p>
                <div class="plib-issued-dates">
                    <i class="fas fa-calendar-alt"></i> {{ $issue->issue_date->format('d M, Y') }}
                    &nbsp;→&nbsp;
                    <i class="fas fa-clock"></i> {{ $issue->due_date->format('d M, Y') }}
                    @if($issue->book && in_array($issue->book->book_type, ['ebook', 'both']) && $issue->book->ebook_url)
                        &nbsp;·&nbsp;
                        <a href="{{ $issue->book->ebook_url }}" target="_blank" rel="noopener" class="plib-ebook-btn"><i class="fas fa-tablet-alt"></i> Read Online</a>
                    @endif
                </div>
            </div>

            <div>
                @if($issue->due_date->isPast())
                    <span class="tpl-chip is-red">{{ (int) $issue->due_date->diffInDays(now()) }}d overdue</span>
                @elseif($issue->due_date->diffInDays(now()) <= 3)
                    <span class="tpl-chip is-amber">{{ (int) now()->diffInDays($issue->due_date) }}d left</span>
                @else
                    <span class="tpl-chip is-green">{{ (int) now()->diffInDays($issue->due_date) }}d left</span>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Search results --}}
@if(request()->has('search') || request()->has('category'))
    <div class="plib-sec">
        <i class="fas fa-search"></i>
        @if(!empty($searchTerm)) Results for "{{ $searchTerm }}" @else Browse Catalog @endif
        <span class="tpl-chip is-muted">{{ $books->total() }}</span>
    </div>

    @if($books->total() > 0)
        @include('parent.library._book_grid', ['bookList' => $books])
        <div class="d-flex justify-content-center mt-2 mb-4">
            {{ $books->appends(request()->query())->links('pagination::bootstrap-4') }}
        </div>
    @else
        <div class="tpl-card no-hover mb-4">
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-search"></i></div>
                <div class="tpl-empty-title">No books found</div>
                <div class="tpl-empty-sub">Nothing matched your search. Try a different title, author or category.</div>
            </div>
        </div>
    @endif
@endif

{{-- Recently added --}}
@if($featuredBooks->count() > 0 && !request()->has('search') && !request()->has('category'))
<div class="plib-sec"><i class="fas fa-star"></i> Recently Added Books</div>
@include('parent.library._book_grid', ['bookList' => $featuredBooks])
@endif

{{-- Categories --}}
@if($categories->count() > 0 && !request()->has('search') && !request()->has('category'))
<div class="plib-sec"><i class="fas fa-th-large"></i> Browse by Category</div>
<div class="plib-cats">
    @foreach($categories as $cat)
    <a href="{{ route('parent.library.index', ['category' => $cat->id]) }}" class="tpl-pill">
        {{ $cat->name }} <span class="tpl-pill-count">{{ $cat->books_count }}</span>
    </a>
    @endforeach
</div>
@endif

{{-- Borrowing history --}}
<div class="plib-sec"><i class="fas fa-history"></i> Borrowing History</div>
<table class="table" id="history-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Book</th>
            <th>Issued</th>
            <th>Returned</th>
            <th>Fine</th>
        </tr>
    </thead>
    <tbody>
        @foreach($issueHistory as $issue)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>
                <div class="d-flex align-items-center" style="gap:10px;">
                    @php $hCover = $issue->book->cover_url ?? ''; @endphp
                    @if($hCover && !str_contains($hCover, 'ui-avatars'))
                        <img src="{{ $hCover }}" alt="" style="width:28px;height:40px;object-fit:cover;border-radius:4px;">
                    @endif
                    <div>
                        <strong>{{ $issue->book->title ?? 'Unknown' }}</strong>
                        @if($issue->book?->author)<br><small class="text-muted">{{ $issue->book->author }}</small>@endif
                    </div>
                </div>
            </td>
            <td class="text-nowrap">{{ $issue->issue_date->format('d M, Y') }}</td>
            <td class="text-nowrap">
                @if($issue->return_date)
                    <span class="tpl-chip is-green"><i class="fas fa-check-circle mr-1"></i> {{ $issue->return_date->format('d M, Y') }}</span>
                @else
                    —
                @endif
            </td>
            <td>
                @if(($issue->fine_amount ?? 0) > 0)
                    <span class="tpl-chip is-red">₹{{ number_format($issue->fine_amount, 2) }}</span>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@stop

@push('js')
<script>
    $(function () {
        tplDataTable('#history-table', {
            order: [[2, 'desc']],
            columnDefs: [{ targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }],
            language: {
                searchPlaceholder: 'Search history…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-book-reader"></i></div>' +
                    '<div class="tpl-empty-title">No borrowing history yet</div>' +
                    '<div class="tpl-empty-sub">Books your child has borrowed and returned will be listed here.</div>' +
                    '</div>'
            },
            tplView: { key: 'parent-library-history' }
        });
    });
</script>
@endpush
