@extends('adminlte::page')

@section('title', 'Surveys & Feedback')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Surveys &amp; Feedback</h3>
        <small class="text-muted">Create surveys, polls and feedback forms — then publish and track responses.</small>
    </div>
    @can('create', \App\Models\Survey\Survey::class)
        <div class="tpl-head-actions">
            <a href="{{ route('school.survey.templates') }}" class="btn tpl-btn-ghost"><i class="fas fa-layer-group mr-1"></i> Templates</a>
            <a href="{{ route('school.survey.create', ['kind' => 'poll']) }}" class="btn tpl-btn-ghost"><i class="fas fa-bolt mr-1"></i> Quick poll</a>
            <a href="{{ route('school.survey.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> New survey</a>
        </div>
    @endcan
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted" style="font-size:12px;"><i class="fas fa-layer-group mr-1"></i>{{ $showAll ? 'Showing all sessions' : 'Showing this session' }}</span>
                @if($showAll)
                    <a href="{{ request()->fullUrlWithoutQuery(['session', 'page']) }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-filter mr-1"></i> This session only</a>
                @else
                    <a href="{{ request()->fullUrlWithQuery(['session' => 'all', 'page' => null]) }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-layer-group mr-1"></i> View all sessions</a>
                @endif
            </div>
            <form method="GET" class="tpl-form form-row align-items-end mb-0">
                @if($showAll)<input type="hidden" name="session" value="all">@endif
                <div class="col-md-5 form-group mb-2">
                    <label class="mb-1">Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Title…">
                </div>
                <div class="col-md-3 form-group mb-2">
                    <label class="mb-1">Kind</label>
                    <select name="kind" class="form-control custom-select">
                        <option value="">All</option>
                        @foreach($kinds as $value => $label)
                            <option value="{{ $value }}" @selected(request('kind') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mb-2">
                    <label class="mb-1">Status</label>
                    <select name="status" class="form-control custom-select">
                        <option value="">All</option>
                        @foreach($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 form-group mb-2">
                    <button class="btn tpl-btn-primary btn-block"><i class="fas fa-filter"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-poll"></i> Surveys</h5>
            <span class="text-muted" style="font-size:12px;">{{ $surveys->total() }} {{ Str::plural('survey', $surveys->total()) }}</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table">
                <thead>
                    <tr>
                        <th class="tpl-td-num">#</th>
                        <th>Title</th>
                        <th>Kind</th>
                        <th class="text-center">Questions</th>
                        <th class="text-center">Sent</th>
                        <th class="text-center">Responses</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($surveys as $survey)
                        <tr>
                            <td class="tpl-td-num">{{ $loop->iteration + ($surveys->currentPage() - 1) * $surveys->perPage() }}</td>
                            <td>
                                <a href="{{ route('school.survey.show', $survey) }}" class="sv-title">{{ $survey->title }}</a>
                                @if($survey->is_anonymous)<span class="tpl-chip is-violet ml-1"><i class="fas fa-user-secret"></i> Anon</span>@endif
                                @if(!empty($survey->recurrence['freq']))<span class="tpl-chip is-blue ml-1"><i class="fas fa-redo"></i> Recurring</span>@endif
                                @if($survey->hasPublicChannel())<span class="tpl-chip is-indigo ml-1"><i class="fas fa-link"></i> Public</span>@endif
                            </td>
                            <td><span class="tpl-chip is-muted">{{ $survey->kind->label() }}</span></td>
                            <td class="text-center">{{ $survey->questions_count }}</td>
                            <td class="text-center">{{ $survey->invitations_count }}</td>
                            <td class="text-center">
                                {{ $survey->responses_count }}
                                @if($survey->invitations_count > 0)
                                    <span class="text-muted" style="font-size:12px;">({{ round($survey->responses_count / max($survey->invitations_count, 1) * 100) }}%)</span>
                                @endif
                            </td>
                            <td><span class="tpl-chip {{ $survey->status->tplChip() }}">{{ $survey->status->label() }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.survey.show', $survey) }}" class="tpl-icon-btn" title="View"><i class="fas fa-eye"></i></a>
                                @if(auth()->user()->can('survey.report.view'))
                                    <a href="{{ route('school.survey.report', $survey) }}" class="tpl-icon-btn" title="Report"><i class="fas fa-chart-bar"></i></a>
                                @endif
                                @can('update', $survey)
                                    <a href="{{ route('school.survey.edit', $survey) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                @endcan
                                @can('delete', $survey)
                                    @if(!$survey->responses_count)
                                        <form action="{{ route('school.survey.destroy', $survey) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this survey?');">
                                            @csrf @method('DELETE')
                                            <button class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-poll"></i></div>
                                    <div class="tpl-empty-title">No surveys yet</div>
                                    <div class="tpl-empty-sub">Create your first survey, a quick poll, or start from a template.</div>
                                    @can('create', \App\Models\Survey\Survey::class)
                                        <a href="{{ route('school.survey.create') }}" class="btn tpl-btn-primary mt-3"><i class="fas fa-plus mr-1"></i> New survey</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($surveys->hasPages())
            <div class="tpl-card-body">{{ $surveys->withQueryString()->links() }}</div>
        @endif
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors come from the global tpl theme. */
    .sv-title { font-weight: 600; color: var(--tpl-text); }
    .sv-title:hover { color: var(--tpl-primary); }
</style>
@stop
