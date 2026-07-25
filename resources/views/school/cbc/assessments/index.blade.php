@extends('adminlte::page')
@section('title', 'CBC Assessments')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-tasks text-success"></i> CBC Assessments</h1>
        <div>
            <a href="{{ route('school.cbc.dashboard') }}" class="btn btn-sm btn-outline-secondary mr-2"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="{{ route('school.cbc.assessments.create') }}" class="btn btn-success shadow-sm rounded-pill"><i class="fas fa-plus"></i> New Assessment</a>
        </div>
    </div>
@stop

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 text-muted"><i class="fas fa-filter text-success"></i> Filter Assessments</h5>
                    <small class="text-muted">Select a class section to view its planned assessments.</small>
                </div>
                <form method="GET" action="{{ route('school.cbc.assessments.index') }}" class="form-inline m-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white"><i class="fas fa-chalkboard-teacher"></i></span>
                        </div>
                        <select name="section_id" class="form-control select2" onchange="this.form.submit()" style="min-width: 250px;">
                            <option value="">-- Choose @term('class') / @term('section') --</option>
                            @foreach($classes as $class)
                                <optgroup label="{{ $class->name }}">
                                    @foreach($class->sections as $section)
                                        <option value="{{ $section->id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>{{ $class->name }} - {{ $section->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if(!request('section_id'))
    <div class="text-center py-5 mt-4 bg-white rounded shadow-sm border border-light">
        <img src="{{ asset('img/undraw_select_option.svg') }}" alt="Select {{ term('class') }}" class="img-fluid mb-4" style="max-height: 200px; opacity: 0.6;">
        <h3 class="text-muted font-weight-light">Select a @term('class') @term('section')</h3>
        <p class="text-muted">You must select a class section from the dropdown above to view or grade its assessments.</p>
    </div>
@elseif($assessments->isEmpty() && request('section_id'))
    <div class="text-center py-5 mt-4 bg-white rounded shadow-sm border-0">
        <div class="mb-4 text-success" style="font-size: 4rem; opacity: 0.5;">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <h3 class="text-muted font-weight-bold">No Assessments Scheduled</h3>
        <p class="text-muted lead">There are no CBC assessments scheduled for this class section yet.</p>
        <div class="mt-3">
            <a href="{{ route('school.cbc.assessments.create') }}" class="btn btn-success btn-lg rounded-pill shadow-sm px-5"><i class="fas fa-plus"></i> Schedule First Assessment</a>
        </div>
        <div class="mt-5 text-left d-inline-block bg-light p-4 rounded text-muted small" style="max-width: 500px;">
            <h6 class="font-weight-bold text-dark"><i class="fas fa-info-circle"></i> How CBC Assessments Work</h6>
            <ol class="pl-3 mb-0">
                <li>Create an assessment (e.g., "Term 1 Mid-Term", "Class Observation").</li>
                <li>Assign it to a specific @term('subject') and @term('class') @term('section').</li>
                <li>Grade students based on the Strands & Sub-strands mapped to that subject using a 1-4 rubric scale.</li>
            </ol>
        </div>
    </div>
@else
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom-0 pt-4">
            <h3 class="card-title font-weight-bold text-muted text-uppercase">Assessment Schedule</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="border-top-0 pl-4">Assessment Name</th>
                            <th class="border-top-0">@term('subject')</th>
                            <th class="border-top-0">Date</th>
                            <th class="border-top-0">Task Type</th>
                            <th class="border-top-0 text-center">Rubric Scale</th>
                            <th class="border-top-0 pr-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assessments as $assessment)
                        <tr>
                            <td class="pl-4 align-middle font-weight-bold text-primary">{{ $assessment->assessment_name }}</td>
                            <td class="align-middle"><i class="fas fa-book text-muted mr-1"></i> {{ $assessment->subject->name }}</td>
                            <td class="align-middle"><i class="far fa-calendar-alt text-muted mr-1"></i> {{ $assessment->assessment_date->format('d M Y') }}</td>
                            <td class="align-middle"><span class="badge badge-success rounded-pill px-3">{{ $assessment->task_type }}</span></td>
                            <td class="align-middle text-center">
                                <div class="badge badge-light border" title="Graded out of {{ $assessment->max_rating }}">1 - {{ $assessment->max_rating }} Scale</div>
                            </td>
                            <td class="pr-4 align-middle text-right">
                                <a href="{{ route('school.cbc.assessments.grade', $assessment) }}" class="btn btn-sm btn-primary rounded-pill px-4 shadow-sm"><i class="fas fa-edit"></i> Enter Marks</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@stop
