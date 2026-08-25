@extends('adminlte::page')
@section('title', isset($question) ? 'Edit Question' : 'Add Question')
@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0">{{ isset($question) ? 'Edit' : 'Add' }} Question</h1></div>
    <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.questions.index') }}">Question Bank</a></li><li class="breadcrumb-item active">{{ isset($question) ? 'Edit' : 'Add' }}</li></ol></div>
</div>
@stop
@section('content')
<a href="{{ route('school.apps.qpg.questions.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>
<div class="card card-primary">
<div class="card-header"><h3 class="card-title">{{ isset($question) ? 'Edit' : 'New' }} Question</h3></div>
<form method="POST" action="{{ isset($question) ? route('school.apps.qpg.questions.update', $question) : route('school.apps.qpg.questions.store') }}">
@csrf
@if(isset($question)) @method('PUT') @endif
<div class="card-body">
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-4"><div class="form-group"><label>Class *</label><select name="class_id" id="qpg-class" class="form-control" required><option value="">Select</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ old('class_id', $question->class_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div></div>
<div class="col-md-4"><div class="form-group"><label>Subject *</label><select name="subject_id" id="qpg-subject" class="form-control" required data-subject-dep="qpg-class" data-selected="{{ old('subject_id', $question->subject_id ?? '') }}"><option value="">Select a class first</option></select></div></div>
<div class="col-md-4"><div class="form-group"><label>Type *</label><select name="question_type" id="qtype" class="form-control" required>@foreach(['mcq'=>'MCQ','true_false'=>'True/False','fill_blank'=>'Fill Blank','very_short'=>'Very Short','short'=>'Short','long'=>'Long','case_study'=>'Case Study','diagram'=>'Diagram','match_column'=>'Match','or'=>'OR'] as $k=>$v)<option value="{{ $k }}" {{ old('question_type', $question->question_type ?? '') == $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select></div></div>
</div>
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Marks *</label><input type="number" name="marks" class="form-control" step="0.5" min="0.5" value="{{ old('marks', $question->marks ?? 1) }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Difficulty *</label><select name="difficulty" class="form-control" required>@foreach(['easy','medium','hard'] as $d)<option value="{{ $d }}" {{ old('difficulty', $question->difficulty ?? 'medium') == $d ? 'selected' : '' }}>{{ ucfirst($d) }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Chapter</label><input type="text" name="chapter" class="form-control" value="{{ old('chapter', $question->chapter ?? '') }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Bloom's</label><select name="bloom_level" class="form-control"><option value="">None</option>@foreach(['remember','understand','apply','analyze','evaluate','create'] as $b)<option value="{{ $b }}" {{ old('bloom_level', $question->bloom_level ?? '') == $b ? 'selected' : '' }}>{{ ucfirst($b) }}</option>@endforeach</select></div></div>
</div>
<div class="form-group"><label>Question (English) *</label><textarea name="question_text_en" class="form-control" rows="4" required>{{ old('question_text_en', $question->question_text_en ?? '') }}</textarea></div>
<div id="opts" style="{{ in_array(old('question_type', $question->question_type ?? 'mcq'), ['mcq','true_false','match_column']) ? '' : 'display:none;' }}">
<h5>Options</h5>
@php $eo = isset($question) ? $question->options->keyBy('option_key') : collect(); @endphp
@foreach(['A','B','C','D'] as $i => $k)
<div class="form-group row"><label class="col-1 col-form-label font-weight-bold">{{ $k }}</label><div class="col-9"><input type="text" name="options[{{ $i }}][option_text_en]" class="form-control" value="{{ old("options.{$i}.option_text_en", $eo->get($k)?->option_text_en ?? '') }}"><input type="hidden" name="options[{{ $i }}][option_key]" value="{{ $k }}"></div><div class="col-2"><div class="form-check mt-2"><input type="checkbox" name="options[{{ $i }}][is_correct]" value="1" class="form-check-input" {{ old("options.{$i}.is_correct", $eo->get($k)?->is_correct ?? false) ? 'checked' : '' }}><label class="form-check-label">Correct</label></div></div></div>
@endforeach
</div>
</div>
<div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> {{ isset($question) ? 'Update' : 'Save' }}</button></div>
</form></div>
@stop
@section('js')
<script>$('#qtype').change(function(){$('#opts').toggle(['mcq','true_false','match_column'].includes($(this).val()));});</script>
@include('apps.tools.question-paper-generator.partials._class_subject_js')
@stop
