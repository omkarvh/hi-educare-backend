@extends('adminlte::page')
@section('title', 'Assign ' . term('subject') . ' Teacher')

@section('css')
<style>
    /* Select2 multi-value chips: readable text + tpl accent */
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        color: #495057;
        background: var(--tpl-primary-soft);
        border-color: var(--tpl-primary-border);
    }
    .assign-tt-table thead th { background: var(--tpl-bg-soft); }
    .assign-tt-table .select2-container { min-width: 160px; }
</style>
@stop

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'assign-teacher'])
@include('school.partials._alerts')

<div class="mb-3">
    <h5 class="mb-0" style="font-weight: 700; color: var(--tpl-text);">Assign teachers to @terms('subject', lower: true) per @term('section', lower: true)</h5>
    <small class="text-muted">Each @term('class', lower: true) saves independently.</small>
</div>

@forelse ($classes as $class)
    {{-- A separate form per class --}}
    <form action="{{ route('school.assign-class-teacher.store') }}" method="POST">
        @csrf
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-chalkboard"></i> {{ $class->name }}</h5>
                @if($class->sections->isNotEmpty() && $class->subjects->isNotEmpty())
                <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save {{ $class->name }}</button>
                @endif
            </div>
            @if($class->sections->isNotEmpty() && $class->subjects->isNotEmpty())
                <div class="table-responsive">
                    <table class="table tpl-table assign-tt-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 25%;">@term('subject')</th>
                                @foreach($class->sections as $section)
                                    <th class="text-center">{{ $section->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($class->subjects as $subject)
                                <tr>
                                    <td><strong>{{ $subject->name }}</strong> <span class="text-muted small">({{ $subject->subject_code }})</span></td>
                                    @foreach($class->sections as $section)
                                        <td>
                                            @php
                                                $assignedTeacherIds = [];
                                                if (isset($assignments[$section->id])) {
                                                    $assignedTeacherIds = $assignments[$section->id]
                                                        ->where('subject_id', $subject->id)
                                                        ->pluck('staff_id')
                                                        ->toArray();
                                                }
                                            @endphp
                                            <select name="assignments[{{ $section->id }}][{{ $subject->id }}][]" class="form-control select2" multiple="multiple">
                                                @foreach ($teachers as $teacher)
                                                    <option value="{{ $teacher->id }}" {{ in_array($teacher->id, $assignedTeacherIds) ? 'selected' : '' }}>
                                                        {{ $teacher->user->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="tpl-card-body text-center text-muted">
                    @if($class->sections->isEmpty()) No @terms('section', lower: true) found for this @term('class', lower: true). @endif
                    @if($class->subjects->isEmpty()) No @terms('subject', lower: true) assigned to this @term('class', lower: true). @endif
                </div>
            @endif
        </div>
    </form>
@empty
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="tpl-empty-title">No @terms('class') found</div>
            <div class="tpl-empty-sub">Create @terms('class', lower: true) and @terms('section', lower: true) first.</div>
        </div>
    </div>
@endforelse
@stop

@section('plugins.Select2', true)

@section('js')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Select Teacher(s)",
            allowClear: true
        });
    });
</script>
@stop
