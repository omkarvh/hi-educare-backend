@extends('adminlte::page')

@section('title', 'Assessments')

@section('content_header')@stop

@section('content')
    @include('school.assessment.partials.header', ['activeTab' => 'assessments'])
    @include('school.assessment.partials.flash')

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">
                    <i class="fas fa-layer-group mr-1"></i>{{ $showAll ? 'Showing all sessions' : 'Showing this session' }}
                </span>
                @if($showAll)
                    <a href="{{ request()->fullUrlWithoutQuery(['session', 'page']) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-filter"></i> This session only</a>
                @else
                    <a href="{{ request()->fullUrlWithQuery(['session' => 'all', 'page' => null]) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-layer-group"></i> View all sessions</a>
                @endif
            </div>
            <form method="GET" class="form-row align-items-end">
                @if($showAll)<input type="hidden" name="session" value="all">@endif
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">Type</label>
                    <select name="type" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">@term('class')</label>
                    <select name="class_id" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group mb-2">
                    <label class="small mb-1">@term('subject')</label>
                    <select name="subject_id" class="form-control form-control-sm">
                        <option value="">All</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected((string) request('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 form-group mb-2">
                    <label class="small mb-1">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 form-group mb-2">
                    <button class="btn btn-sm btn-secondary btn-block"><i class="fas fa-filter"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>@term('subject')</th>
                        <th>@term('class') / @term('section')</th>
                        <th class="text-center">Marks</th>
                        <th class="text-center">Sittings</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assessments as $assessment)
                        <tr>
                            <td>
                                <a href="{{ route('school.assessment.assessments.show', $assessment) }}">
                                    <strong>{{ $assessment->title }}</strong>
                                </a>
                            </td>
                            <td><span class="badge badge-light border">{{ $assessment->type->label() }}</span></td>
                            <td>{{ optional($assessment->subject)->name ?? '—' }}</td>
                            <td>
                                {{ optional($assessment->schoolClass)->name ?? '—' }}
                                @if($assessment->section)<span class="text-muted">/ {{ $assessment->section->name }}</span>@endif
                            </td>
                            <td class="text-center">{{ rtrim(rtrim(number_format($assessment->total_marks, 2), '0'), '.') }}</td>
                            <td class="text-center">{{ $assessment->occurrences_count }}</td>
                            <td class="text-right">
                                <a href="{{ route('school.assessment.assessments.show', $assessment) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-eye"></i></a>
                                @can('update', $assessment)
                                    <a href="{{ route('school.assessment.assessments.edit', $assessment) }}" class="btn btn-xs btn-outline-secondary"><i class="fas fa-edit"></i></a>
                                @endcan
                                @can('delete', $assessment)
                                    <form action="{{ route('school.assessment.assessments.destroy', $assessment) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this assessment?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No assessments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assessments->hasPages())
            <div class="card-footer">{{ $assessments->links() }}</div>
        @endif
    </div>
@stop
