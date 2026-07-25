@extends('adminlte::page')
@section('title', 'Support')

@php
    $statusTone = ['open' => 'is-amber', 'in_progress' => 'is-blue', 'resolved' => 'is-green', 'closed' => 'is-gray'];
    $prioTone   = ['low' => 'is-gray', 'normal' => 'is-blue', 'high' => 'is-amber', 'urgent' => 'is-red'];
@endphp

@section('content_header')
<div class="tpl-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-life-ring text-primary mr-1"></i> Support</h3>
        <small class="text-muted">Raise a query to the platform team and track its resolution</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.support.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> New Ticket</a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Filter pills --}}
<div class="tpl-toolbar mb-3">
    <a href="{{ route('school.support.index') }}" class="tpl-pill {{ !$status ? 'active' : '' }}">
        All <span class="tpl-pill-count">{{ $counts['all'] }}</span>
    </a>
    <a href="{{ route('school.support.index', ['status' => 'open']) }}" class="tpl-pill {{ $status === 'open' ? 'active' : '' }}">
        Open <span class="tpl-pill-count">{{ $counts['open'] }}</span>
    </a>
    <a href="{{ route('school.support.index', ['status' => 'resolved']) }}" class="tpl-pill {{ $status === 'resolved' ? 'active' : '' }}">
        Resolved <span class="tpl-pill-count">{{ $counts['closed'] }}</span>
    </a>
</div>

<div class="tpl-card no-hover">
    @if($tickets->isEmpty())
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-life-ring"></i></div>
            <div class="tpl-empty-title">No tickets yet</div>
            <div class="tpl-empty-sub">Need help or want to request a feature? Open your first ticket.</div>
            <a href="{{ route('school.support.create') }}" class="btn tpl-btn-primary mt-2"><i class="fas fa-plus mr-1"></i> New Ticket</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table tpl-table tpl-table-stack mb-0">
                <thead>
                    <tr>
                        <th style="width:48px;">#</th>
                        <th>Ticket</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Last update</th>
                        <th class="text-right">&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $t)
                        <tr>
                            <td data-label="#" class="text-muted">{{ $tickets->firstItem() + $loop->index }}</td>
                            <td data-label="Ticket">
                                <a href="{{ route('school.support.show', $t) }}" class="tpl-cell-primary">
                                    {{ $t->subject }}
                                    @if($t->school_unread > 0)
                                        <span class="tpl-chip is-red ml-1" title="New reply">{{ $t->school_unread }} new</span>
                                    @endif
                                </a>
                                <div class="text-muted small">{{ $t->reference }} · {{ $t->messages_count }} message{{ $t->messages_count == 1 ? '' : 's' }}</div>
                            </td>
                            <td data-label="Category">{{ $t->categoryLabel() }}</td>
                            <td data-label="Priority"><span class="tpl-chip {{ $prioTone[$t->priority] ?? 'is-gray' }}">{{ ucfirst($t->priority) }}</span></td>
                            <td data-label="Status"><span class="tpl-chip {{ $statusTone[$t->status] ?? 'is-gray' }}">{{ ucfirst(str_replace('_',' ',$t->status)) }}</span></td>
                            <td data-label="Last update">{{ optional($t->last_reply_at)->diffForHumans() ?? $t->created_at->diffForHumans() }}</td>
                            <td class="text-right">
                                <a href="{{ route('school.support.show', $t) }}" class="btn btn-sm tpl-btn-ghost">Open <i class="fas fa-arrow-right ml-1"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-2">{{ $tickets->links() }}</div>
    @endif
</div>
@stop
