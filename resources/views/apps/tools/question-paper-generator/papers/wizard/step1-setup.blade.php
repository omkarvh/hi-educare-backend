@extends('adminlte::page')
@section('title', 'Create Paper — Step 1')
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">Create Paper — Setup</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li><li class="breadcrumb-item active">Step 1</li></ol></div></div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>
<div class="card card-primary">
<div class="card-header"><h3 class="card-title"><i class="fas fa-cog mr-1"></i> Paper Setup</h3></div>
<form method="POST" action="{{ route('school.apps.qpg.papers.store-setup') }}">@csrf
<div class="card-body">
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-6"><div class="form-group"><label>Paper Title *</label><input type="text" name="title" class="form-control" value="{{ old('title') }}" required placeholder="e.g. Class 10 Maths Unit Test 1"></div></div>
<div class="col-md-3"><div class="form-group"><label>Class *</label><select name="class_id" class="form-control" required><option value="">Select</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Subject *</label><select name="subject_id" class="form-control" required><option value="">Select</option>@foreach($subjects as $s)<option value="{{ $s->id }}" {{ old('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div></div>
</div>
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Exam Type</label><select name="exam_type" class="form-control"><option value="">Select</option>@foreach(['Unit Test','Half Yearly','Annual','Weekly Test','Pre-Board','Practice'] as $t)<option value="{{ $t }}" {{ old('exam_type') == $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Total Marks *</label><input type="number" name="total_marks" class="form-control" min="1" value="{{ old('total_marks', 80) }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Duration (minutes)</label><input type="number" name="duration_minutes" class="form-control" min="1" value="{{ old('duration_minutes', 180) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Template</label><select name="template_id" class="form-control"><option value="">Default (CBSE)</option>@foreach($templates as $t)<option value="{{ $t->id }}" {{ old('template_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></div></div>
</div>
<div class="form-group"><label>General Instructions (English)</label><textarea name="instructions_en" class="form-control" rows="3" placeholder="e.g. All questions are compulsory.">{{ old('instructions_en') }}</textarea></div>
</div>
<div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-arrow-right mr-1"></i> Next: Configure Sections</button></div>
</form></div>
@stop
