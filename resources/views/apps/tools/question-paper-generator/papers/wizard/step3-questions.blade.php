@extends('adminlte::page')
@section('title', 'Create Paper — Step 3: Assign Questions')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0">{{ $paper->title }} — Assign Questions</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li>
            <li class="breadcrumb-item">Step 3 of 4</li>
        </ol>
    </div>
</div>
@stop

@section('content')

{{-- Wizard Progress Bar --}}
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted"><i class="fas fa-check-circle text-success mr-1"></i> Step 1: Setup</span>
            <i class="fas fa-chevron-right text-muted"></i>
            <span class="text-muted"><i class="fas fa-check-circle text-success mr-1"></i> Step 2: Sections</span>
            <i class="fas fa-chevron-right text-muted"></i>
            <span class="font-weight-bold text-primary"><i class="fas fa-arrow-circle-right mr-1"></i> Step 3: Assign Questions</span>
            <i class="fas fa-chevron-right text-muted"></i>
            <span class="text-muted"><i class="far fa-circle mr-1"></i> Step 4: Preview & Generate</span>
        </div>
    </div>
</div>

{{-- Instructions --}}
<div class="callout callout-info">
    <h5><i class="fas fa-info-circle mr-1"></i> How to assign questions</h5>
    <p class="mb-0">For each section below, tick the checkboxes next to the questions you want to include.
    The <strong>required count</strong> is shown in each section header. You can select more or fewer — the system is flexible.</p>
</div>

@if($questions->isEmpty())
    <div class="callout callout-warning">
        <h5><i class="fas fa-exclamation-triangle mr-1"></i> No Questions Available</h5>
        <p>There are no questions in the bank for <strong>{{ $paper->schoolClass?->name }}</strong> / <strong>{{ $paper->subject?->name }}</strong>.</p>
        <a href="{{ route('school.apps.qpg.questions.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Add Questions First</a>
        <a href="{{ route('school.apps.qpg.import.form') }}" class="btn btn-success btn-sm ml-1"><i class="fas fa-file-upload mr-1"></i> Import from Excel</a>
    </div>
@else
    <form method="POST" action="{{ route('school.apps.qpg.papers.store-questions', $paper) }}" id="assign-form">
        @csrf

        @foreach($paper->sections as $si => $section)
            @php
                // Filter questions by section type (if specified)
                $filtered = $section->question_type
                    ? $questions->where('question_type', $section->question_type)
                    : $questions;
                $typeName = $section->section_title_en ?? ucwords(str_replace('_', ' ', $section->question_type ?? 'Any Type'));
                $sectionMarks = $section->marks_per_question * $section->question_count;

                // Get already assigned question IDs (for re-editing)
                $assignedIds = $section->paperQuestions->pluck('question_id')->toArray();
            @endphp

            <div class="card card-outline card-primary mb-3">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="badge badge-primary mr-2">Section {{ $section->section_label }}</span>
                        {{ $typeName }}
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-info mr-2">
                            {{ $section->marks_per_question }} marks × {{ $section->question_count }} = {{ $sectionMarks }} marks
                        </span>
                        <span class="badge badge-light" id="counter-{{ $si }}">
                            Selected: <strong class="selected-count">0</strong> / {{ $section->question_count }} needed
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <input type="hidden" name="assignments[{{ $si }}][section_id]" value="{{ $section->id }}">

                    @if($filtered->isEmpty())
                        <div class="p-3 text-center text-muted">
                            <i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>
                            No <strong>{{ ucwords(str_replace('_', ' ', $section->question_type ?? '')) }}</strong> questions found for this class/subject.
                            <br>
                            <a href="{{ route('school.apps.qpg.questions.create') }}" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="fas fa-plus mr-1"></i> Add Questions
                            </a>
                        </div>
                    @else
                        <table class="table table-sm table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width:40px" class="text-center">
                                        <input type="checkbox" class="select-all-section" data-section="{{ $si }}" title="Select/Deselect All">
                                    </th>
                                    <th style="width:40%">Question</th>
                                    <th>Type</th>
                                    <th>Marks</th>
                                    <th>Difficulty</th>
                                    <th>Chapter</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($filtered as $q)
                                    @php $isAssigned = in_array($q->id, $assignedIds); @endphp
                                    <tr class="{{ $isAssigned ? 'table-success' : '' }}">
                                        <td class="text-center">
                                            <input type="checkbox"
                                                   name="assignments[{{ $si }}][question_ids][]"
                                                   value="{{ $q->id }}"
                                                   class="q-check q-check-{{ $si }}"
                                                   data-section="{{ $si }}"
                                                   {{ $isAssigned ? 'checked' : '' }}>
                                        </td>
                                        <td>
                                            {{ Str::limit($q->question_text_en, 100) }}
                                            @if($q->hasOptions())
                                                <br>
                                                <small class="text-muted">
                                                    @foreach($q->options->take(4) as $opt)
                                                        <span class="{{ $opt->is_correct ? 'text-success font-weight-bold' : '' }}">
                                                            {{ $opt->option_key }}) {{ Str::limit($opt->option_text_en, 25) }}
                                                        </span>
                                                        @if(!$loop->last) &nbsp;|&nbsp; @endif
                                                    @endforeach
                                                </small>
                                            @endif
                                        </td>
                                        <td><span class="badge badge-info">{{ ucwords(str_replace('_', ' ', $q->question_type)) }}</span></td>
                                        <td>{{ $q->marks }}</td>
                                        <td>
                                            @php $diffClass = ['easy' => 'badge-success', 'medium' => 'badge-warning', 'hard' => 'badge-danger'][$q->difficulty] ?? 'badge-secondary'; @endphp
                                            <span class="badge {{ $diffClass }}">{{ ucfirst($q->difficulty) }}</span>
                                        </td>
                                        <td>{{ $q->chapter ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        @endforeach

        {{-- Submit --}}
        <div class="row mb-3">
            <div class="col-md-6">
                <a href="{{ route('school.apps.qpg.papers.sections', $paper) }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Sections
                </a>
            </div>
            <div class="col-md-6 text-right">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-arrow-right mr-1"></i> Next: Preview & Generate
                </button>
            </div>
        </div>
    </form>
@endif
@stop

@section('js')
<script>
$(function() {
    // Update selected counter per section
    function updateCounter(sectionIdx) {
        var count = $('.q-check-' + sectionIdx + ':checked').length;
        $('#counter-' + sectionIdx + ' .selected-count').text(count);

        // Visual feedback: green if matches required, yellow if not
        var badge = $('#counter-' + sectionIdx);
        badge.removeClass('badge-light badge-success badge-warning');
        var needed = parseInt(badge.text().match(/(\d+) needed/)?.[1] || 0);
        badge.addClass(count === needed ? 'badge-success' : (count > 0 ? 'badge-warning' : 'badge-light'));
    }

    // Highlight row on check
    $('.q-check').change(function() {
        $(this).closest('tr').toggleClass('table-success', $(this).is(':checked'));
        updateCounter($(this).data('section'));
    });

    // Select all toggle per section
    $('.select-all-section').change(function() {
        var si = $(this).data('section');
        var checked = $(this).is(':checked');
        $('.q-check-' + si).prop('checked', checked).closest('tr').toggleClass('table-success', checked);
        updateCounter(si);
    });

    // Initialize counters on page load (for pre-checked items)
    @foreach($paper->sections as $si => $section)
        updateCounter({{ $si }});
    @endforeach
});
</script>
@stop
