@extends('adminlte::page')

@section('title', 'Assign Elective ' . terms('subject'))

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'assign-electives'])
@include('school.partials._alerts')

{{-- Filter --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-filter"></i> Select @term('class') &amp; @term('section')</h5>
    </div>
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('school.assign-electives.index') }}">
            <div class="row align-items-end">
                <div class="col-md-4">
                    <div class="form-group mb-3 mb-md-0">
                        <label>@term('class')</label>
                        <select name="class_id" class="form-control" onchange="this.form.submit()">
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-3 mb-md-0">
                        <label>@term('section')</label>
                        <select name="section_id" class="form-control" onchange="this.form.submit()">
                            <option value="">Select @term('section')</option>
                            @if($selectedClassId)
                                @foreach(\App\Models\Section::where('school_class_id', $selectedClassId)->get() as $section)
                                    <option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>
                                        {{ $section->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('school.assign-electives.index') }}" class="btn tpl-btn-ghost btn-block">
                        <i class="fas fa-times mr-1"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

@if($selectedSectionId && $students->isNotEmpty())
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-list-ol"></i> Assign @terms('subject')</h5>
    </div>
    <form method="POST" action="{{ route('school.assign-electives.store') }}">
        @csrf
        <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
        <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">

        <div class="table-responsive p-0" style="max-height: 600px;">
            <table class="table tpl-table table-head-fixed text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Adm No.</th>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        @foreach($electiveSubjects as $groupName => $subjects)
                            <th>{{ $groupName ?: 'Other Electives' }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                        <tr>
                            <td>{{ $student->admission_no }}</td>
                            <td>{{ $student->roll_no ?? '-' }}</td>
                            <td><strong>{{ $student->full_name }}</strong></td>

                            @foreach($electiveSubjects as $groupName => $subjects)
                                <td>
                                    <div class="custom-control custom-radio">
                                        <input class="custom-control-input" type="radio"
                                               id="none_{{ $student->id }}_{{ Str::slug($groupName) }}"
                                               name="assignments[{{ $student->id }}][{{ Str::slug($groupName) }}]"
                                               value="" checked>
                                        <label for="none_{{ $student->id }}_{{ Str::slug($groupName) }}" class="custom-control-label font-weight-normal text-muted">
                                            None
                                        </label>
                                    </div>

                                    @foreach($subjects as $subject)
                                        @php $isAssigned = $student->electiveSubjects->contains('id', $subject->id); @endphp
                                        <div class="custom-control custom-radio mt-1">
                                            <input class="custom-control-input" type="radio"
                                                   id="subj_{{ $student->id }}_{{ $subject->id }}"
                                                   name="assignments[{{ $student->id }}][{{ Str::slug($groupName) }}]"
                                                   value="{{ $subject->id }}"
                                                   {{ $isAssigned ? 'checked' : '' }}>
                                            <label for="subj_{{ $student->id }}_{{ $subject->id }}" class="custom-control-label {{ $isAssigned ? 'font-weight-bold text-primary' : '' }}">
                                                {{ $subject->name }}
                                                <small>({{ $subject->subject_code }})</small>
                                            </label>
                                        </div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="tpl-card-foot">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Assignments</button>
        </div>
    </form>
</div>
@elseif($selectedSectionId)
    <div class="tpl-banner">
        <i class="fas fa-info-circle mr-1"></i> No students found in this {{ term('section', lower: true) }}, or no Elective @terms('subject') enabled for it.
        <br><small>Tip: create @terms('subject', lower: true) with Type = 'Elective' and assign them to this @term('class')/@term('section') first.</small>
    </div>
@endif
@stop
