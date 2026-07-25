@extends('adminlte::page')
@section('title', 'Appraisal')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'appraisals'])
@include('school.partials._alerts')

@php
    $statusChip = ['pending' => 'is-muted', 'self_review' => 'is-blue', 'in_review' => 'is-amber', 'completed' => 'is-indigo', 'acknowledged' => 'is-green'];
    $locked = in_array($appraisal->status, ['completed', 'acknowledged']);
@endphp

<div class="row">
    <div class="col-md-4">
        <div class="tpl-card mb-3">
            <div class="tpl-card-body">
                <h5 class="mb-1">{{ optional($appraisal->staff->user)->name ?? 'Staff' }}</h5>
                <p class="text-muted mb-2">{{ $appraisal->staff->designation ?? '' }}</p>
                <ul class="list-group list-group-unbordered">
                    <li class="list-group-item d-flex justify-content-between"><b>Cycle</b> <span>{{ $appraisal->cycle->name }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><b>Reviewer</b> <span>{{ optional($appraisal->reviewer)->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><b>Status</b> <span class="tpl-chip {{ $statusChip[$appraisal->status] ?? 'is-muted' }}">{{ $appraisal->status_label }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><b>Overall</b> <span>{{ !is_null($appraisal->overall_score) ? $appraisal->overall_score . '%' : '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><b>Grade</b> <span class="h5 mb-0">{{ $appraisal->grade ?? '—' }}</span></li>
                </ul>
            </div>
        </div>

        @if($isOwner && $appraisal->status === 'completed')
        <div class="tpl-card mb-3">
            <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-check-double"></i> Acknowledge</div></div>
            <form action="{{ route('school.appraisals.acknowledge', $appraisal) }}" method="POST">
                @csrf
                <div class="tpl-card-body tpl-form">
                    <p class="small text-muted">Confirm you have read this appraisal. You may add comments.</p>
                    <textarea name="employee_comments" class="form-control" rows="3" placeholder="Your comments (optional)"></textarea>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-check mr-1"></i> Acknowledge</button>
                </div>
            </form>
        </div>
        @endif

        @if($appraisal->employee_comments)
        <div class="tpl-card mb-3">
            <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-comment"></i> Employee Comments</div></div>
            <div class="tpl-card-body">{{ $appraisal->employee_comments }}</div>
        </div>
        @endif
    </div>

    <div class="col-md-8">
        <div class="tpl-card">
            <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-star-half-alt"></i> Scorecard</div></div>
            @if($canReview && !$locked)
            <form action="{{ route('school.appraisals.update', $appraisal) }}" method="POST">
                @csrf @method('PUT')
                <div class="tpl-card-body tpl-form table-responsive">
                    <table class="table tpl-table" style="width:100%">
                        <thead>
                            <tr><th>Criterion</th><th class="text-center" style="width:120px;">Score</th><th class="text-center" style="width:90px;">Weight</th><th>Comment</th></tr>
                        </thead>
                        <tbody>
                            @foreach($appraisal->scores as $score)
                            <tr>
                                <td>{{ $score->criterion_name }}<div class="text-muted small">out of {{ $score->max_score }}</div></td>
                                <td><input type="number" step="0.01" min="0" max="{{ $score->max_score }}" name="scores[{{ $score->id }}][score]" class="form-control form-control-sm" value="{{ old('scores.'.$score->id.'.score', $score->score) }}"></td>
                                <td class="text-center align-middle">{{ rtrim(rtrim(number_format($score->weight, 2), '0'), '.') }}</td>
                                <td><input type="text" name="scores[{{ $score->id }}][comment]" class="form-control form-control-sm" value="{{ old('scores.'.$score->id.'.comment', $score->comment) }}"></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="form-group">
                        <label>Reviewer Comments</label>
                        <textarea name="reviewer_comments" class="form-control" rows="3">{{ old('reviewer_comments', $appraisal->reviewer_comments) }}</textarea>
                    </div>
                </div>
                <div class="tpl-card-foot" style="justify-content:space-between;">
                    <a href="{{ route('school.appraisals.index', ['cycle_id' => $appraisal->appraisal_cycle_id]) }}" class="btn tpl-btn-ghost">Back</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Scores</button>
                </div>
            </form>
            @if($canReview)
            <div class="tpl-card-foot" style="background: var(--tpl-bg-soft);">
                <span class="text-muted small mr-2">Save scores first, then finalise:</span>
                <form action="{{ route('school.appraisals.submit', $appraisal) }}" method="POST" class="d-inline" onsubmit="return confirm('Finalise and lock this appraisal?')">
                    @csrf
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-paper-plane mr-1"></i> Submit Appraisal</button>
                </form>
            </div>
            @endif
            @else
            {{-- Read-only scorecard --}}
            <div class="tpl-card-body table-responsive">
                <table class="table tpl-table" style="width:100%">
                    <thead><tr><th>Criterion</th><th class="text-center">Score</th><th class="text-center">Weight</th><th>Comment</th></tr></thead>
                    <tbody>
                        @foreach($appraisal->scores as $score)
                        <tr>
                            <td>{{ $score->criterion_name }}<div class="text-muted small">out of {{ $score->max_score }}</div></td>
                            <td class="text-center">{{ !is_null($score->score) ? $score->score : '—' }}</td>
                            <td class="text-center">{{ rtrim(rtrim(number_format($score->weight, 2), '0'), '.') }}</td>
                            <td>{{ $score->comment ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($appraisal->reviewer_comments)
                <h6 class="text-muted mt-3">Reviewer Comments</h6>
                <p>{{ $appraisal->reviewer_comments }}</p>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
@stop
