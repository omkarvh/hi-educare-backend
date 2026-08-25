@extends('adminlte::page')
@section('title', 'Create Paper — Step 2: Sections')
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">{{ $paper->title }} — Sections</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li><li class="breadcrumb-item active">Step 2</li></ol></div></div>
@stop
@section('content')
@include('apps.tools.question-paper-generator.papers.wizard._steps', ['current' => 2])
@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif
@if(session('warning'))<div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('warning') }}</div>@endif
<a href="{{ route('school.apps.qpg.papers.edit', $paper) }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to setup</a>
<div class="card card-primary">
<div class="card-header"><h3 class="card-title"><i class="fas fa-th-list mr-1"></i> Section Builder</h3><div class="card-tools"><span class="badge badge-light">Total Marks: {{ $paper->total_marks }}</span></div></div>
<form method="POST" action="{{ route('school.apps.qpg.papers.store-sections', $paper) }}">@csrf
<div class="card-body">
<div id="sections-container">
@forelse($paper->sections as $i => $sec)
    @include('apps.tools.question-paper-generator.papers.wizard._section-row', ['index' => $i, 'sec' => $sec])
@empty
    @include('apps.tools.question-paper-generator.papers.wizard._section-row', ['index' => 0, 'sec' => null])
@endforelse
</div>
<button type="button" id="add-section" class="btn btn-outline-primary btn-sm mt-2"><i class="fas fa-plus mr-1"></i> Add Section</button>
</div>
<div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-arrow-right mr-1"></i> Next: Pick Questions</button></div>
</form></div>
@stop
@section('js')
<script>
var sIdx = {{ $paper->sections->count() ?: 1 }};
$('#add-section').click(function(){
    var lbl = String.fromCharCode(65 + sIdx);
    var html = '<div class="border rounded p-3 mb-2 section-row"><div class="row"><div class="col-md-1"><input type="text" name="sections['+sIdx+'][section_label]" class="form-control form-control-sm" value="'+lbl+'" readonly></div><div class="col-md-3"><input type="text" name="sections['+sIdx+'][section_title_en]" class="form-control form-control-sm" placeholder="Section title"></div><div class="col-md-2"><select name="sections['+sIdx+'][question_type]" class="form-control form-control-sm"><option value="">Any</option><option value="mcq">MCQ</option><option value="short">Short</option><option value="long">Long</option><option value="very_short">Very Short</option><option value="fill_blank">Fill Blank</option><option value="true_false">True/False</option></select></div><div class="col-md-2"><input type="number" name="sections['+sIdx+'][marks_per_question]" class="form-control form-control-sm" placeholder="Marks each" step="0.5" min="0.5" required></div><div class="col-md-2"><input type="number" name="sections['+sIdx+'][question_count]" class="form-control form-control-sm" placeholder="Count" min="1" required></div><div class="col-md-2"><button type="button" class="btn btn-danger btn-sm remove-section"><i class="fas fa-trash"></i></button></div></div></div>';
    $('#sections-container').append(html);
    sIdx++;
});
$(document).on('click','.remove-section',function(){ $(this).closest('.section-row').remove(); });
</script>
@stop
