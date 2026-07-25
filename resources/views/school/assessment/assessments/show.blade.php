@extends('adminlte::page')

@section('title', $assessment->title)

@section('content_header')@stop

@section('content')
    @include('school.assessment.partials.header', ['activeTab' => 'assessments'])
    @include('school.assessment.partials.flash')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="m-0">{{ $assessment->title }}</h4>
        <div>
            @can('update', $assessment)
                <a href="{{ route('school.assessment.assessments.edit', $assessment) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-edit mr-1"></i> Edit</a>
            @endcan
            <a href="{{ route('school.assessment.assessments.index') }}" class="btn btn-sm btn-default"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Details</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tr><th class="text-muted">Type</th><td>{{ $assessment->type->label() }}</td></tr>
                        <tr><th class="text-muted">@term('subject')</th><td>{{ optional($assessment->subject)->name ?? '—' }}</td></tr>
                        <tr><th class="text-muted">@term('class')</th><td>{{ optional($assessment->schoolClass)->name ?? '—' }}@if($assessment->section) / {{ $assessment->section->name }}@else <span class="text-muted">(whole class)</span>@endif</td></tr>
                        <tr><th class="text-muted">Total marks</th><td>{{ rtrim(rtrim(number_format($assessment->total_marks, 2), '0'), '.') }}</td></tr>
                        <tr><th class="text-muted">Passing</th><td>{{ $assessment->passing_marks !== null ? rtrim(rtrim(number_format($assessment->passing_marks, 2), '0'), '.') : '—' }}</td></tr>
                        <tr><th class="text-muted">Recurrence</th><td>{{ $assessment->frequency->label() }}</td></tr>
                        @if($assessment->conducted_via)<tr><th class="text-muted">Conducted via</th><td>{{ $assessment->conducted_via->label() }}</td></tr>@endif
                    </table>
                    @if($assessment->instructions)
                        <div class="p-3 border-top"><small class="text-muted d-block mb-1">Instructions</small>{{ $assessment->instructions }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Sittings</h3></div>
                @if($assessment->frequency->isRecurring())
                    <div class="card-body pb-0">
                        <div class="alert alert-light border mb-0 py-2 small">
                            <i class="fas fa-sync-alt text-info mr-1"></i>
                            <strong>{{ $assessment->frequency->label() }}</strong> assessment — publishing a sitting automatically schedules the next one.
                        </div>
                    </div>
                @endif
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-center">Marks entered</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($occurrences as $occurrence)
                                <tr>
                                    <td>{{ $occurrence->scheduled_date->format('d M Y') }}</td>
                                    <td><span class="badge badge-{{ $occurrence->status->color() }}">{{ $occurrence->status->label() }}</span></td>
                                    <td class="text-center">{{ $occurrence->entered_count }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('school.assessment.occurrences.marks', $occurrence) }}" class="btn btn-xs btn-primary">
                                            <i class="fas fa-table mr-1"></i>{{ $occurrence->isLocked() ? 'View' : 'Enter' }} marks
                                        </a>
                                        <a href="{{ route('school.assessment.occurrences.marksheet', $occurrence) }}" class="btn btn-xs btn-outline-secondary" target="_blank">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        @can('publish', $occurrence)
                                            @if($occurrence->isPublished())
                                                <form action="{{ route('school.assessment.occurrences.reopen', $occurrence) }}" method="POST" class="d-inline" onsubmit="return confirm('Reopen this sitting for editing?');">
                                                    @csrf
                                                    <button class="btn btn-xs btn-outline-warning"><i class="fas fa-unlock"></i> Reopen</button>
                                                </form>
                                            @elseif($occurrence->status->value !== 'cancelled')
                                                <form action="{{ route('school.assessment.occurrences.publish', $occurrence) }}" method="POST" class="d-inline" onsubmit="return confirm('Publish results for this sitting?');">
                                                    @csrf
                                                    <button class="btn btn-xs btn-success"><i class="fas fa-check"></i> Publish</button>
                                                </form>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No sittings yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
