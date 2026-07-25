@extends('adminlte::page')

@section('title', $book->title . ' — Library')

@php
    // Member display name — the same fallback chain is needed in both tables below.
    $memberName = function ($issue) {
        if (! $issue->member) {
            return null;
        }
        return $issue->member->user->name
            ?? trim(($issue->member->first_name ?? '') . ' ' . ($issue->member->last_name ?? '')) ?: null;
    };
@endphp

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Book Details</h3>
        <small class="text-muted">{{ $book->title }}</small>
    </div>
    <div class="d-flex flex-wrap" style="gap:8px;">
        <a href="{{ route('school.library.books.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
        <a href="{{ route('school.library.books.edit', $book) }}" class="btn tpl-btn-primary">
            <i class="fas fa-pen mr-1"></i> Edit
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    {{-- Left: Book Card --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body text-center">
                <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="lib-show-cover mb-3">
                <h4 class="lib-show-title">{{ $book->title }}</h4>
                @if($book->author)
                    <p class="lib-show-author"><i class="fas fa-user-edit mr-1"></i>{{ $book->author }}</p>
                @endif

                {{-- Availability --}}
                @if($book->is_unavailable)
                    <div class="lib-avail is-out">
                        <i class="fas fa-times-circle mr-1"></i> All copies checked out
                    </div>
                @else
                    <div class="lib-avail is-ok">
                        <i class="fas fa-check-circle mr-1"></i> {{ $book->available_quantity }} of {{ $book->quantity }} available
                    </div>
                @endif

                {{-- Metadata --}}
                <dl class="lib-meta">
                    @if($book->isbn)
                        <dt>ISBN</dt><dd><code>{{ $book->isbn }}</code></dd>
                    @endif
                    @if($book->barcode)
                        <dt>Barcode</dt><dd><code>{{ $book->barcode }}</code></dd>
                    @endif
                    @if($book->category)
                        <dt>Category</dt><dd><span class="tpl-chip is-indigo">{{ $book->category->name }}</span></dd>
                    @endif
                    @if($book->publisher)
                        <dt>Publisher</dt><dd>{{ $book->publisher }}</dd>
                    @endif
                    @if($book->publication_year)
                        <dt>Year</dt><dd>{{ $book->publication_year }}</dd>
                    @endif
                    @if($book->edition)
                        <dt>Edition</dt><dd>{{ $book->edition }}</dd>
                    @endif
                    @if($book->language)
                        <dt>Language</dt><dd>{{ ucfirst($book->language) }}</dd>
                    @endif
                    @if($book->page_count)
                        <dt>Pages</dt><dd>{{ number_format($book->page_count) }}</dd>
                    @endif
                    @if($book->subject)
                        <dt>@term('subject')</dt><dd>{{ $book->subject }}</dd>
                    @endif
                    @if($book->rack_number)
                        <dt>Rack</dt><dd><span class="tpl-chip is-muted"><i class="fas fa-map-marker-alt mr-1"></i>{{ $book->rack_number }}</span></dd>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Stats --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-chart-bar"></i> Statistics</h5>
            </div>
            <div class="tpl-card-body">
                <div class="lib-stat"><span>Total Copies</span><strong>{{ $book->quantity }}</strong></div>
                <div class="lib-stat"><span>Available</span><strong class="text-success">{{ $book->available_quantity }}</strong></div>
                <div class="lib-stat"><span>Currently Issued</span><strong class="text-warning">{{ $activeIssues->count() }}</strong></div>
                <div class="lib-stat"><span>Times Issued (All Time)</span><strong>{{ $totalTimesIssued }}</strong></div>

                <div class="lib-bar mt-3">
                    <div class="lib-bar-fill" style="width: {{ $book->availability_percent }}%"></div>
                </div>
                <small class="text-muted">{{ $book->availability_percent }}% availability</small>
            </div>
        </div>
    </div>

    {{-- Right: Description + Issue History --}}
    <div class="col-lg-8">
        {{-- Description --}}
        @if($book->description)
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-align-left"></i> Description</h5>
            </div>
            <div class="tpl-card-body">
                <p class="lib-desc mb-0">{{ $book->description }}</p>
            </div>
        </div>
        @endif

        {{-- Currently Issued To --}}
        @if($activeIssues->count() > 0)
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-hand-holding"></i> Currently Issued To</h5>
                <span class="tpl-chip is-amber">{{ $activeIssues->count() }} out</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Type</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeIssues as $issue)
                        <tr>
                            <td>{{ $memberName($issue) ?? '—' }}</td>
                            <td><span class="tpl-chip is-muted">{{ class_basename($issue->member_type) }}</span></td>
                            <td class="text-nowrap">{{ $issue->issue_date->format('d M, Y') }}</td>
                            <td class="text-nowrap {{ $issue->is_overdue ? 'text-danger font-weight-bold' : '' }}">
                                {{ $issue->due_date->format('d M, Y') }}
                            </td>
                            <td>
                                @if($issue->is_overdue)
                                    <span class="tpl-chip is-red">Overdue ({{ $issue->overdue_days }}d)</span>
                                @else
                                    <span class="tpl-chip is-amber">Issued</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Issue History --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-history"></i> Issue History</h5>
                <span class="tpl-chip is-muted">{{ $totalTimesIssued }} total</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Issued</th>
                            <th>Due</th>
                            <th>Returned</th>
                            <th>Fine</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($book->issues as $issue)
                        <tr>
                            <td>{{ $memberName($issue) ?? '—' }}</td>
                            <td class="text-nowrap">{{ $issue->issue_date->format('d M, Y') }}</td>
                            <td class="text-nowrap">{{ $issue->due_date->format('d M, Y') }}</td>
                            <td class="text-nowrap">{{ $issue->return_date ? $issue->return_date->format('d M, Y') : '—' }}</td>
                            <td class="text-nowrap">
                                @if($issue->fine_amount > 0)
                                    <span class="text-danger font-weight-bold">{{ school_currency_symbol(Auth::user()->school ?? null) }}{{ number_format($issue->fine_amount, 2) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($issue->status === 'returned')
                                    <span class="tpl-chip is-green">Returned</span>
                                @elseif($issue->is_overdue)
                                    <span class="tpl-chip is-red">Overdue</span>
                                @else
                                    <span class="tpl-chip is-amber">Issued</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-history"></i></div>
                                    <div class="tpl-empty-title">Never issued</div>
                                    <div class="tpl-empty-sub">This book has not been checked out yet.</div>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .lib-show-cover {
        max-height: 280px;
        max-width: 100%;
        object-fit: cover;
        border-radius: var(--tpl-radius);
        border: 1px solid var(--tpl-border);
        box-shadow: var(--tpl-card-shadow);
    }
    .lib-show-title { font-weight: 700; color: var(--tpl-text); font-size: 1.15rem; margin-bottom: 2px; }
    .lib-show-author { font-size: 13px; color: var(--tpl-text-3); margin-bottom: 12px; }

    /* Availability banner — the one thing a librarian looks for first. */
    .lib-avail {
        border-radius: var(--tpl-radius-sm);
        padding: 8px 12px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 14px;
    }
    .lib-avail.is-ok { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .lib-avail.is-out { background: var(--tpl-red-soft); color: var(--tpl-red); }

    /* Metadata as a definition list rather than a borderless table. */
    .lib-meta {
        display: grid;
        grid-template-columns: 40% 1fr;
        gap: 8px 10px;
        text-align: left;
        margin: 0;
        font-size: 13px;
    }
    .lib-meta dt { font-weight: 600; color: var(--tpl-text-3); }
    .lib-meta dd { margin: 0; color: var(--tpl-text); overflow-wrap: anywhere; }
    .lib-meta code { background: var(--tpl-primary-soft); color: var(--tpl-primary); border-radius: 4px; padding: 1px 5px; }

    .lib-stat {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 0;
        font-size: 13px;
        color: var(--tpl-text-3);
        border-bottom: 1px solid var(--tpl-divider);
    }
    .lib-stat:last-of-type { border-bottom: 0; }
    .lib-stat strong { color: var(--tpl-text); }

    .lib-bar { height: 8px; border-radius: 999px; background: var(--tpl-amber-soft); overflow: hidden; }
    .lib-bar-fill { height: 100%; background: var(--tpl-green); }

    .lib-desc { line-height: 1.7; font-size: 13.5px; color: var(--tpl-text-2); }
</style>
@stop
