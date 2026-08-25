@extends('adminlte::page')
@section('title', 'Paper Preview')
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">{{ $paper->title }} — Preview</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.papers.index') }}">Papers</a></li><li class="breadcrumb-item active">Preview</li></ol></div></div>
@stop
@section('content')
@include('apps.tools.question-paper-generator.papers.wizard._steps', ['current' => 4])
<a href="{{ route('school.apps.qpg.papers.pick-questions', $paper) }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to questions</a>
@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>@endif
@if(isset($validation) && !$validation['valid'])<div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $validation['message'] }}</div>@endif

<div class="row mb-3">
<div class="col-md-8">
    <div class="card"><div class="card-header"><h3 class="card-title"><i class="fas fa-eye mr-1"></i> Paper Preview</h3></div>
    <div class="card-body">
    <table class="table table-sm table-bordered"><tbody>
    <tr><th>Title</th><td>{{ $paper->title }}</td></tr>
    <tr><th>Class</th><td>{{ $paper->schoolClass?->name ?? '-' }}</td></tr>
    <tr><th>Subject</th><td>{{ $paper->subject?->name ?? '-' }}</td></tr>
    <tr><th>Exam Type</th><td>{{ $paper->exam_type ?? '-' }}</td></tr>
    <tr><th>Total Marks</th><td>{{ $paper->total_marks }}</td></tr>
    <tr><th>Duration</th><td>{{ $paper->duration_minutes ? $paper->duration_minutes . ' min' : '-' }}</td></tr>
    </tbody></table>
    @if($paper->instructions_en)<div class="callout callout-info"><strong>Instructions:</strong><br>{{ $paper->instructions_en }}</div>@endif

    @foreach($paper->sections as $section)
    <h5 class="mt-3 border-bottom pb-1">Section {{ $section->section_label }}: {{ $section->section_title_en ?? '' }} <small class="text-muted">({{ $section->marks_per_question }} marks × {{ $section->question_count }})</small></h5>
    @if($section->instructions_en)<p class="text-muted small">{{ $section->instructions_en }}</p>@endif
    @foreach($section->paperQuestions as $pq)
        <div class="mb-2 pl-3"><strong>Q{{ $pq->question_number }}.</strong> {{ $pq->question ? strip_tags($pq->question->question_text_en) : '—' }} <span class="badge badge-light">[{{ $pq->getEffectiveMarks() }} marks]</span>
        @if($pq->question?->hasOptions())<ul class="mb-0">@foreach($pq->question->options as $opt)<li>{{ $opt->option_key }}) {{ $opt->option_text_en }} @if($opt->is_correct)<span class="badge badge-success">✓</span>@endif</li>@endforeach</ul>@endif
        </div>
    @endforeach
    @endforeach
    </div></div>
</div>
<div class="col-md-4">
    <div class="card card-success"><div class="card-header"><h3 class="card-title"><i class="fas fa-download mr-1"></i> Generate</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('school.apps.qpg.papers.generate', $paper) }}">@csrf
        <button type="submit" class="btn btn-success btn-block mb-2"><i class="fas fa-file-pdf mr-1"></i> Generate PDF</button>
        </form>
        @if($paper->isGenerated())
        <hr>
        <p class="text-muted small mb-2"><i class="fas fa-file-pdf mr-1"></i> <strong>Standard Downloads</strong></p>
        <a href="{{ route('school.apps.qpg.papers.download', [$paper, 'paper']) }}" class="btn btn-primary btn-block mb-2"><i class="fas fa-download mr-1"></i> Download Paper</a>
        <a href="{{ route('school.apps.qpg.papers.download', [$paper, 'answer_key']) }}" class="btn btn-info btn-block mb-2"><i class="fas fa-key mr-1"></i> Download Answer Key</a>

        <hr>
        <p class="text-muted small mb-2"><i class="fas fa-book-open mr-1"></i> <strong>Booklet Print</strong></p>
        <a href="{{ route('school.apps.qpg.papers.download-booklet', $paper) }}" class="btn btn-outline-primary btn-block mb-2"><i class="fas fa-book-open mr-1"></i> Download Booklet PDF</a>
        <div class="callout callout-info py-2 px-3 mt-2" style="font-size:11px;">
            <strong>How to print:</strong><br>
            1. Print the booklet PDF <strong>double-sided</strong> (flip on short edge)<br>
            2. Fold all sheets together in half<br>
            3. Staple along the spine<br>
            <i class="fas fa-lightbulb text-warning mr-1"></i> Each sheet has 2 pages per side = 50% paper savings
        </div>
        @endif
    </div></div>
</div>
</div>
@stop
