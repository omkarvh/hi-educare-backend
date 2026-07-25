@extends('adminlte::page')
@section('title', 'Support Tickets')

@php
    $statusTone = ['open' => 'is-amber', 'in_progress' => 'is-blue', 'resolved' => 'is-green', 'closed' => 'is-gray'];
    $prioTone   = ['low' => 'is-gray', 'normal' => 'is-blue', 'high' => 'is-amber', 'urgent' => 'is-red'];
@endphp

@section('content_header')
<div class="tpl-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-headset text-primary mr-1"></i> Support Tickets</h3>
        <small class="text-muted">Queries raised by schools — triage, reply and resolve</small>
    </div>
</div>
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

{{-- Stat strip --}}
<div class="row mb-2">
    @php
        $cards = [
            ['Open', $stats['open'], 'fas fa-folder-open', 'text-warning'],
            ['In Progress', $stats['in_progress'], 'fas fa-spinner', 'text-info'],
            ['Resolved', $stats['resolved'], 'fas fa-check-circle', 'text-success'],
            ['Unread activity', $stats['unread'], 'fas fa-bell', 'text-danger'],
        ];
    @endphp
    @foreach($cards as [$label, $val, $ico, $tone])
        <div class="col-6 col-lg-3 mb-2">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body d-flex align-items-center" style="gap:12px;">
                    <i class="{{ $ico }} {{ $tone }}" style="font-size:22px;"></i>
                    <div>
                        <div style="font-size:22px;font-weight:700;line-height:1;">{{ $val }}</div>
                        <div class="text-muted small">{{ $label }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('superadmin.support.index') }}" class="form-row align-items-end">
            <div class="form-group col-md-3 mb-2">
                <label class="small text-muted mb-1">Search</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Subject or TKT-…">
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="small text-muted mb-1">Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    @foreach(\App\Models\SupportTicket::STATUSES as $s)
                        <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="small text-muted mb-1">Priority</label>
                <select name="priority" class="form-control">
                    <option value="">All</option>
                    @foreach(\App\Models\SupportTicket::PRIORITIES as $p)
                        <option value="{{ $p }}" {{ $priority === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>
            @if($schools->count() > 1)
            <div class="form-group col-md-3 mb-2">
                <label class="small text-muted mb-1">School</label>
                <select name="school_id" class="form-control">
                    <option value="">All schools</option>
                    @foreach($schools as $s)
                        <option value="{{ $s->id }}" {{ (string) $schoolId === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="form-group col-md-2 mb-2">
                <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="tpl-card no-hover">
    @if($tickets->isEmpty())
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-headset"></i></div>
            <div class="tpl-empty-title">No tickets match</div>
            <div class="tpl-empty-sub">Nothing here for the current filters.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table tpl-table tpl-table-stack mb-0">
                <thead>
                    <tr>
                        <th style="width:48px;">#</th>
                        <th>Ticket</th>
                        <th>School</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-right">&nbsp;</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $t)
                        <tr>
                            <td data-label="#" class="text-muted">{{ $tickets->firstItem() + $loop->index }}</td>
                            <td data-label="Ticket">
                                <a href="{{ route('superadmin.support.show', $t) }}" class="tpl-cell-primary">
                                    {{ $t->subject }}
                                    @if($t->admin_unread > 0)
                                        <span class="tpl-chip is-red ml-1">{{ $t->admin_unread }} new</span>
                                    @endif
                                </a>
                                <div class="text-muted small">{{ $t->reference }}</div>
                            </td>
                            <td data-label="School">{{ $t->school->name ?? '—' }}</td>
                            <td data-label="Category">{{ $t->categoryLabel() }}</td>
                            <td data-label="Priority"><span class="tpl-chip {{ $prioTone[$t->priority] ?? 'is-gray' }}">{{ ucfirst($t->priority) }}</span></td>
                            <td data-label="Status"><span class="tpl-chip {{ $statusTone[$t->status] ?? 'is-gray' }}">{{ ucfirst(str_replace('_',' ',$t->status)) }}</span></td>
                            <td data-label="Updated">{{ optional($t->last_reply_at)->diffForHumans() ?? $t->created_at->diffForHumans() }}</td>
                            <td class="text-right">
                                <a href="{{ route('superadmin.support.show', $t) }}" class="btn btn-sm tpl-btn-ghost">Open <i class="fas fa-arrow-right ml-1"></i></a>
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
