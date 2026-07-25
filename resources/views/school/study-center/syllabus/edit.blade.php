@extends('adminlte::page')

@section('title', 'Edit Syllabus Item')

@section('content_header')
    <h3>Edit Syllabus Item</h3>
@stop

@section('content')
@include('school.partials._alerts')
<div class="card card-primary">
    <div class="card-header"><h3 class="card-title">Editing: {{ $syllabus->title }}</h3></div>
    <form action="{{ route('school.study-center.syllabus.update', $syllabus) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="form-group">
                <label for="parent_id">Parent Chapter (Optional)</label>
                <select name="parent_id" id="parent_id" class="form-control">
                    <option value="">None (This is a Chapter/Unit)</option>
                    @foreach($chapters as $chapter)
                        <option value="{{ $chapter->id }}" @selected(old('parent_id', $syllabus->parent_id) == $chapter->id)>
                            {{ $chapter->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $syllabus->title) }}" required>
            </div>
             <div class="form-group">
                <label for="description">Description (Optional)</label>
                <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $syllabus->description) }}</textarea>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Update Item</button>
            <a href="{{ route('school.study-center.syllabus.index', ['class_id' => $syllabus->school_class_id, 'subject_id' => $syllabus->subject_id]) }}" class="btn btn-secondary">Back to Syllabus</a>
        </div>
    </form>
</div>
@stop

