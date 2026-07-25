@extends('adminlte::page')
@section('title', 'Import Questions')
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">Import Questions from Excel</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li><li class="breadcrumb-item active">Import</li></ol></div></div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.questions.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>@endif
<div class="row">
<div class="col-md-8">
<div class="card card-primary">
<div class="card-header"><h3 class="card-title"><i class="fas fa-file-upload mr-1"></i> Upload Questions</h3></div>
<form method="POST" action="{{ route('school.apps.qpg.import.store') }}" enctype="multipart/form-data">@csrf
<div class="card-body">
<div class="row">
<div class="col-md-6"><div class="form-group"><label>Class *</label><select name="class_id" class="form-control" required><option value="">Select</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div></div>
<div class="col-md-6"><div class="form-group"><label>Subject *</label><select name="subject_id" class="form-control" required><option value="">Select</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div></div>
</div>
<div class="form-group"><label>Excel File (.xlsx) *</label><input type="file" name="file" class="form-control-file" accept=".xlsx,.xls" required></div>
</div>
<div class="card-footer"><button type="submit" class="btn btn-success"><i class="fas fa-upload mr-1"></i> Import</button></div>
</form></div></div>
<div class="col-md-4">
<div class="card card-info">
<div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Instructions</h3></div>
<div class="card-body">
<ol class="pl-3"><li>Download the <a href="{{ route('school.apps.qpg.import.template') }}">Excel template</a></li><li>Fill in questions following the column format</li><li>Select the class and subject</li><li>Upload and the system will validate each row</li></ol>
<a href="{{ route('school.apps.qpg.import.template') }}" class="btn btn-info btn-block"><i class="fas fa-download mr-1"></i> Download Template</a>
</div></div></div></div>
@if(session('import_errors') && count(session('import_errors')) > 0)
<div class="card card-warning"><div class="card-header"><h3 class="card-title"><i class="fas fa-exclamation-triangle mr-1"></i> Import Errors</h3></div>
<div class="card-body p-0"><table class="table table-sm table-striped mb-0"><thead><tr><th>Row</th><th>Field</th><th>Error</th></tr></thead><tbody>
@foreach(session('import_errors') as $err)<tr><td>{{ $err['row'] }}</td><td>{{ $err['field'] }}</td><td>{{ $err['error'] }}</td></tr>@endforeach
</tbody></table></div></div>
@endif
@stop
