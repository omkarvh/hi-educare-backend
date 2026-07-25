{{-- resources/views/school/academics/subjects/create.blade.php --}}
@extends('adminlte::page')
@section('title', 'Add New ' . term('subject'))

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New @term('subject')</h3>
    <small class="text-muted">Add a compulsory or elective @term('subject', lower: true)</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-book"></i> New @term('subject')</h5>
    </div>
    <form method="POST" action="{{ route('school.subjects.store') }}">
        @csrf
        <div class="tpl-card-body">
            <div class="form-group">
                <label for="name">@term('subject') Name</label>
                <input type="text" class="form-control" id="name" name="name" placeholder="e.g., Mathematics" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label for="subject_code">@term('subject') Code (Optional)</label>
                <input type="text" class="form-control" id="subject_code" name="subject_code" placeholder="e.g., MATH-101" value="{{ old('subject_code') }}">
            </div>
            <div class="form-group">
                <label for="type">@term('subject') Type</label>
                <select name="type" id="type" class="form-control" onchange="toggleElectiveGroup()">
                    <option value="compulsory">Compulsory (Default)</option>
                    <option value="elective" {{ old('type') == 'elective' ? 'selected' : '' }}>Elective (Optional)</option>
                </select>
                <small class="text-muted">Compulsory subjects are taken by everyone in the section. Electives are chosen by students.</small>
            </div>
            <div class="form-group mb-0" id="elective_group_div" style="display: {{ old('type') == 'elective' ? 'block' : 'none' }};">
                <label for="elective_group_name">Elective Group Name (Required for Electives)</label>
                <input type="text" class="form-control" id="elective_group_name" name="elective_group_name" placeholder="e.g., Science Options, Second Language" value="{{ old('elective_group_name') }}">
                <small class="text-muted">Group subjects together. e.g. 'French' and 'Spanish' belong to 'Second Language'.</small>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.subjects.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save @term('subject')</button>
        </div>
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Compulsory vs Elective</div>
            <ul class="tpl-tips">
                <li><strong>Compulsory</strong> @terms('subject', lower: true) are taken by every student in the @term('section', lower: true).</li>
                <li><strong>Elective</strong> @terms('subject', lower: true) are chosen by students — they need an <strong>Elective Group</strong>.</li>
                <li>Group related electives together, e.g. <strong>French</strong> &amp; <strong>Spanish</strong> under "Second Language".</li>
                <li>The @term('subject', lower: true) <strong>code</strong> is optional but handy for report cards and imports.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop

@section('js')
<script>
    function toggleElectiveGroup() {
        var type = document.getElementById('type').value;
        var groupDiv = document.getElementById('elective_group_div');
        if (type === 'elective') {
            groupDiv.style.display = 'block';
            document.getElementById('elective_group_name').required = true;
        } else {
            groupDiv.style.display = 'none';
            document.getElementById('elective_group_name').required = false;
        }
    }
    document.addEventListener('DOMContentLoaded', toggleElectiveGroup);
</script>
@stop
