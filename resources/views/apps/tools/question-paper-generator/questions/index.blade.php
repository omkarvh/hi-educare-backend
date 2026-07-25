@extends('adminlte::page')
@section('title', 'Question Bank')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0">Question Bank</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li>
            <li class="breadcrumb-item active">Question Bank</li>
        </ol>
    </div>
</div>
@stop

@section('content')
<a href="{{ route('school.apps.qpg.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to QPG</a>

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif
@if(session('warning'))<div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('warning') }}</div>@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-database mr-1"></i> Question Bank</h3>
        <div class="card-tools">
            <a href="{{ route('school.apps.qpg.questions.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Add Question</a>
            <a href="{{ route('school.apps.qpg.import.form') }}" class="btn btn-success btn-sm ml-1"><i class="fas fa-file-upload mr-1"></i> Import</a>
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3"><select id="filter-class" class="form-control form-control-sm"><option value="">All Classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select id="filter-subject" class="form-control form-control-sm"><option value="">All Subjects</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select id="filter-type" class="form-control form-control-sm"><option value="">All Types</option>@foreach(['mcq','true_false','fill_blank','short','long','very_short','case_study','diagram','match_column','or'] as $t)<option value="{{ $t }}">{{ ucwords(str_replace('_',' ',$t)) }}</option>@endforeach</select></div>
            <div class="col-md-2"><select id="filter-difficulty" class="form-control form-control-sm"><option value="">All Difficulty</option><option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option></select></div>
            <div class="col-md-2"><button id="btn-filter" class="btn btn-info btn-sm btn-block"><i class="fas fa-filter mr-1"></i> Filter</button></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm" id="questions-table">
                <thead><tr><th style="width:5%">#</th><th style="width:25%">Question</th><th>Type</th><th>Marks</th><th>Difficulty</th><th>Chapter</th><th>Class</th><th>Subject</th><th style="width:10%">Actions</th></tr></thead>
                <tbody id="questions-tbody"><tr><td colspan="9" class="text-center text-muted">Use filters above and click Filter to load questions.</td></tr></tbody>
            </table>
        </div>
        <div id="pagination-wrapper" class="mt-2"></div>
    </div>
</div>
@stop

@section('js')
<script>
$(function() {
    function loadQuestions(page) {
        page = page || 1;
        $.getJSON("{{ route('school.apps.qpg.questions.data') }}", {
            class_id: $('#filter-class').val(), subject_id: $('#filter-subject').val(),
            question_type: $('#filter-type').val(), difficulty: $('#filter-difficulty').val(), page: page
        }, function(res) {
            var tbody = $('#questions-tbody').empty();
            if (!res.data || res.data.length === 0) { tbody.html('<tr><td colspan="9" class="text-center text-muted">No questions found.</td></tr>'); return; }
            $.each(res.data, function(i, q) {
                var text = (q.question_text_en || '').substring(0, 80) + ((q.question_text_en||'').length > 80 ? '...' : '');
                var diffBadge = {easy:'badge-success',medium:'badge-warning',hard:'badge-danger'}[q.difficulty] || 'badge-secondary';
                tbody.append('<tr><td>'+q.id+'</td><td>'+$('<span>').text(text).html()+'</td><td><span class="badge badge-info">'+q.question_type.replace(/_/g,' ')+'</span></td><td>'+q.marks+'</td><td><span class="badge '+diffBadge+'">'+q.difficulty+'</span></td><td>'+(q.chapter||'-')+'</td><td>'+(q.school_class?q.school_class.name:'-')+'</td><td>'+(q.subject?q.subject.name:'-')+'</td><td><a href="/school/apps/question-paper/questions/'+q.id+'/edit" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i></a> <form method="POST" action="/school/apps/question-paper/questions/'+q.id+'" style="display:inline" onsubmit="return confirm(\'Delete?\')">@csrf @method("DELETE")<button class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button></form></td></tr>');
            });
            var pgHtml = '';
            if (res.last_page > 1) { for (var p = 1; p <= res.last_page; p++) { pgHtml += '<button class="btn btn-sm '+(p===res.current_page?'btn-primary':'btn-outline-primary')+' mr-1 page-btn" data-page="'+p+'">'+p+'</button>'; } }
            $('#pagination-wrapper').html(pgHtml);
        });
    }
    $('#btn-filter').click(function() { loadQuestions(1); });
    $(document).on('click', '.page-btn', function() { loadQuestions($(this).data('page')); });
    loadQuestions(1);
});
</script>
@stop
