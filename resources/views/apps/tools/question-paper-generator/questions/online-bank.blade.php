@extends('adminlte::page')
@section('title', 'Import from Online Exam Bank')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0">Import from Online Exam Bank</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li>
            <li class="breadcrumb-item active">Online Bank</li>
        </ol>
    </div>
</div>
@stop

@section('content')
<a href="{{ route('school.apps.qpg.import.form') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to Excel import</a>

@foreach(['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $variant)
    @if(session($key))
        <div class="alert alert-{{ $variant }} alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session($key) }}</div>
    @endif
@endforeach

<div class="callout callout-info">
    <p class="mb-0"><i class="fas fa-info-circle mr-1"></i> These questions live in your <strong>Online Exam</strong> bank.
    Importing <strong>copies</strong> the selected ones into this Question Paper bank — a snapshot, so later edits on either side won't sync.
    Comprehension passages and unsupported types are skipped.</p>
</div>

{{-- Filters (GET) --}}
<div class="card card-outline card-primary">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('school.apps.qpg.online-bank.form') }}" class="form-row align-items-end">
            <div class="col-md-3 form-group mb-2">
                <label class="small mb-1">Class</label>
                <select name="class_id" id="ob-class" class="form-control form-control-sm">
                    <option value="">Any</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-2">
                <label class="small mb-1">Subject</label>
                <select name="subject_id" id="ob-subject" class="form-control form-control-sm"
                        data-subject-dep="ob-class" data-subject-mode="filter" data-any-label="Any"
                        data-selected="{{ request('subject_id') }}">
                    <option value="">Any</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">Type</label>
                <select name="question_type" class="form-control form-control-sm">
                    <option value="">Any</option>
                    @foreach($typeOptions as $k => $label)<option value="{{ $k }}" @selected(request('question_type') == $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <label class="small mb-1">Difficulty</label>
                <select name="difficulty" class="form-control form-control-sm">
                    <option value="">Any</option>
                    @foreach(['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $k => $label)
                        <option value="{{ $k }}" @selected(request('difficulty') == $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group mb-2">
                <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-search mr-1"></i> Search</button>
            </div>
        </form>
    </div>
</div>

@if(request()->hasAny(['class_id', 'subject_id']) && $questions->isEmpty())
    <div class="callout callout-warning mb-0"><i class="fas fa-exclamation-triangle mr-1"></i> No matching questions in the Online Exam bank.</div>
@elseif($questions->isNotEmpty())
    <form method="POST" action="{{ route('school.apps.qpg.online-bank.import') }}" id="ob-form">
        @csrf
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-list mr-1"></i> {{ $questions->count() }} question(s) found</h3>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-import mr-1"></i> Import selected</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width:40px" class="text-center"><input type="checkbox" id="ob-all" title="Select all"></th>
                            <th>Question</th>
                            <th style="width:130px">Type</th>
                            <th style="width:110px">Difficulty</th>
                            <th style="width:80px">Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($questions as $q)
                            <tr>
                                <td class="text-center"><input type="checkbox" class="ob-check" name="question_ids[]" value="{{ $q->id }}"></td>
                                <td>{{ Str::limit(strip_tags($q->question), 120) }}</td>
                                <td><span class="badge badge-info">{{ $typeOptions[$q->question_type] ?? $q->question_type }}</span></td>
                                <td>{{ ucfirst($q->difficulty ?: '—') }}</td>
                                <td>{{ (float) $q->marks }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
@else
    <div class="callout callout-info mb-0"><i class="fas fa-search mr-1"></i> Pick a class or subject and Search to list questions.</div>
@endif
@stop

@section('js')
<script>
$(function () {
    $('#ob-all').on('change', function () {
        $('.ob-check').prop('checked', $(this).is(':checked'));
    });
    $('#ob-form').on('submit', function (e) {
        if (!$('.ob-check:checked').length) { e.preventDefault(); alert('Select at least one question to import.'); }
    });
});
</script>
@include('apps.tools.question-paper-generator.partials._class_subject_js')
@stop
