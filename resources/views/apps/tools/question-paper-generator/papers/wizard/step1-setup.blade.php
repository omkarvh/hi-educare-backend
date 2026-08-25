@extends('adminlte::page')
@php $editing = isset($paper); @endphp
@section('title', ($editing ? 'Edit Paper' : 'Create Paper') . ' — Step 1')
@section('content_header')
<div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">{{ $editing ? 'Edit Paper' : 'Create Paper' }} — Setup</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.index') }}">QPG</a></li><li class="breadcrumb-item active">Step 1</li></ol></div></div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.papers.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back to papers</a>

{{-- Wizard progress (steps are clickable once the paper exists) --}}
@includeWhen($editing, 'apps.tools.question-paper-generator.papers.wizard._steps', ['paper' => $paper ?? null, 'current' => 1])

<div class="card card-primary">
<div class="card-header"><h3 class="card-title"><i class="fas fa-cog mr-1"></i> Paper Setup</h3></div>
<form method="POST" action="{{ $editing ? route('school.apps.qpg.papers.update-setup', $paper) : route('school.apps.qpg.papers.store-setup') }}">@csrf
@if($editing)@method('PUT')@endif
<div class="card-body">
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-6"><div class="form-group"><label>Paper Title *</label><input type="text" name="title" class="form-control" value="{{ old('title', $paper->title ?? '') }}" required placeholder="e.g. Class 10 Maths Unit Test 1"></div></div>
<div class="col-md-3"><div class="form-group"><label>Class *</label><select name="class_id" id="qpg-class" class="form-control" required><option value="">Select</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id', $paper->class_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Subject *</label><select name="subject_id" id="qpg-subject" class="form-control" required data-subject-dep="qpg-class" data-selected="{{ old('subject_id', $paper->subject_id ?? '') }}"><option value="">Select a class first</option></select></div></div>
</div>
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Exam Type</label><select name="exam_type" class="form-control"><option value="">Select</option>@foreach(['Unit Test','Half Yearly','Annual','Weekly Test','Pre-Board','Practice'] as $t)<option value="{{ $t }}" {{ old('exam_type', $paper->exam_type ?? '') == $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Total Marks *</label><input type="number" name="total_marks" class="form-control" min="1" value="{{ old('total_marks', $paper->total_marks ?? 80) }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Duration (minutes)</label><input type="number" name="duration_minutes" class="form-control" min="1" value="{{ old('duration_minutes', $paper->duration_minutes ?? 180) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Template</label><select name="template_id" class="form-control"><option value="">Default (CBSE)</option>@foreach($templates as $t)<option value="{{ $t->id }}" {{ old('template_id', $paper->template_id ?? '') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></div></div>
</div>
<div class="form-group"><label>General Instructions (English)</label><textarea name="instructions_en" class="form-control" rows="3" placeholder="e.g. All questions are compulsory.">{{ old('instructions_en', $paper->instructions_en ?? '') }}</textarea></div>
</div>
<div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-arrow-right mr-1"></i> {{ $editing ? 'Save & Continue' : 'Next: Configure Sections' }}</button></div>
</form></div>
@stop

@section('js')
    @include('apps.tools.question-paper-generator.partials._class_subject_js')
@stop
