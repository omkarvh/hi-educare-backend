@extends('adminlte::page')

@section('title', 'Feedback Triage')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Feedback Triage</h3>
    <small class="text-muted">Turn feedback into action — assign an owner, set a status, close the loop.</small>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="sv-stats mb-3">
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico is-red"><i class="fas fa-folder-open"></i></div><div><div class="sv-stat-num">{{ $counts['open'] }}</div><div class="sv-stat-lbl">Open</div></div></div>
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico is-amber"><i class="fas fa-exclamation"></i></div><div><div class="sv-stat-num">{{ $counts['urgent'] }}</div><div class="sv-stat-lbl">Urgent open</div></div></div>
        <div class="sv-stat"><div class="sv-stat-ico tpl-ico is-blue"><i class="fas fa-user-check"></i></div><div><div class="sv-stat-num">{{ $counts['mine'] }}</div><div class="sv-stat-lbl">Assigned to me</div></div></div>
    </div>

    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-body">
            <form method="GET" class="tpl-form form-row align-items-end mb-0">
                <div class="col-md-3 form-group mb-2">
                    <label class="mb-1">Status</label>
                    <select name="status" class="form-control custom-select">
                        <option value="">All</option>
                        @foreach($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mb-2">
                    <label class="mb-1">Priority</label>
                    <select name="priority" class="form-control custom-select">
                        <option value="">All</option>
                        @foreach($priorities as $value => $label)<option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mb-2">
                    <label class="mb-1">Assignee</label>
                    <select name="assigned_to" class="form-control custom-select">
                        <option value="">Anyone</option>
                        @foreach($assignees as $u)<option value="{{ $u->id }}" @selected((string) request('assigned_to') === (string) $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mb-2 d-flex align-items-end" style="gap:10px;">
                    <label class="tpl-switch mb-0 mr-2"><input type="checkbox" name="open_only" value="1" @checked(request('open_only'))><span class="slider"></span></label>
                    <span style="font-size:13px;">Open only</span>
                    <button class="btn tpl-btn-primary btn-block ml-auto" style="max-width:120px;"><i class="fas fa-filter mr-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-clipboard-list"></i> Feedback actions</h5>
            <span class="text-muted" style="font-size:12px;">{{ $actions->total() }} {{ Str::plural('item', $actions->total()) }}</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table">
                <thead>
                    <tr>
                        <th class="tpl-td-num">#</th>
                        <th>Title</th>
                        <th>Survey</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Owner</th>
                        <th>Flagged</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($actions as $action)
                        <tr>
                            <td class="tpl-td-num">{{ $loop->iteration + ($actions->currentPage() - 1) * $actions->perPage() }}</td>
                            <td><a href="{{ route('school.feedback.show', $action) }}" class="sv-title">{{ $action->title }}</a></td>
                            <td class="text-muted">{{ optional($action->survey)->title ?? '—' }}</td>
                            <td><span class="tpl-chip {{ $action->priority->tplChip() }}">{{ $action->priority->label() }}</span></td>
                            <td><span class="tpl-chip {{ $action->status->tplChip() }}">{{ $action->status->label() }}</span></td>
                            <td>{{ optional($action->assignee)->name ?? '—' }}</td>
                            <td class="text-muted" style="font-size:12px;">{{ $action->created_at->diffForHumans() }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.feedback.show', $action) }}" class="tpl-icon-btn" title="Open"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-clipboard-check"></i></div>
                                    <div class="tpl-empty-title">No feedback flagged yet</div>
                                    <div class="tpl-empty-sub">Open a survey's responses and flag items that need follow-up.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($actions->hasPages())<div class="tpl-card-body">{{ $actions->withQueryString()->links() }}</div>@endif
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-stats { display: grid; grid-template-columns: repeat(3, minmax(min(100%, 220px), 1fr)); gap: 14px; }
    .sv-stat { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 14px 16px; }
    .sv-stat-num { font-size: 22px; font-weight: 700; color: var(--tpl-text); line-height: 1; }
    .sv-stat-lbl { font-size: 12px; color: var(--tpl-text-3); margin-top: 3px; }
    .sv-title { font-weight: 600; color: var(--tpl-text); }
    .sv-title:hover { color: var(--tpl-primary); }
</style>
@stop
