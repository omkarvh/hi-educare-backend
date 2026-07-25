@extends('adminlte::page')
@section('title', 'CBC Strands & Outcomes')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-stream text-primary"></i> Strands & Learning Outcomes</h1>
        <a href="{{ route('school.cbc.dashboard') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
@stop

@section('content')
{{-- Embedded Guidance Alert --}}
<div class="alert alert-info shadow-sm mb-4">
    <h5><i class="icon fas fa-lightbulb"></i> How it works</h5>
    In the CBC framework, you don't just teach "Math". You teach a <strong>Strand</strong> (e.g., "Numbers") which is broken down into specific <strong>Sub-Strands</strong> (e.g., "Addition"). Each Sub-Strand has a specific <strong>Learning Outcome</strong> that students must achieve, measured on a 1-4 scale.
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h3 class="card-title text-muted font-weight-bold text-uppercase"><i class="fas fa-filter"></i> 1. Select @term('subject')</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('school.cbc.strands.index') }}">
                    <div class="form-group">
                        <select name="subject_id" class="form-control select2" onchange="this.form.submit()">
                            <option value="">-- Choose a @term('subject') to begin --</option>
                            @foreach($classesList as $class)
                                @if($class->subjects->count() > 0)
                                <optgroup label="{{ $class->name }}">
                                    @foreach($class->subjects as $subject)
                                        <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>
                                            {{ $subject->name }}
                                            @if($subject->type === 'elective') (Elective) @endif
                                        </option>
                                    @endforeach
                                </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>

        @if(request('subject_id'))
        <div class="card shadow-sm border-0 mt-3 border-top-success">
            <div class="card-header bg-white">
                <h3 class="card-title text-success font-weight-bold"><i class="fas fa-plus-circle"></i> 2. Add New Strand</h3>
            </div>
            <div class="card-body bg-light">
                <form method="POST" action="{{ route('school.cbc.strands.store') }}">
                    @csrf
                    <input type="hidden" name="subject_id" value="{{ request('subject_id') }}">
                    <div class="form-group">
                        <label class="text-muted">Strand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-lg" placeholder="e.g. Health Education" required>
                    </div>
                    <button type="submit" class="btn btn-success btn-block btn-lg shadow-sm"><i class="fas fa-save"></i> Create Strand</button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-8">
        @if(!request('subject_id'))
            {{-- Beautiful Empty State when no subject is selected --}}
            <div class="text-center py-5 mt-4">
                <img src="{{ asset('img/undraw_select_option.svg') }}" alt="Select {{ term('subject') }}" class="img-fluid mb-4" style="max-height: 200px; opacity: 0.6;">
                <h3 class="text-muted font-weight-light">Select a subject on the left</h3>
                <p class="text-muted">Choose a subject to view or manage its Strands and Learning Outcomes.</p>
            </div>
        @elseif($strands->isEmpty() && request('subject_id'))
            {{-- Empty State for selected subject --}}
            <div class="text-center py-5 mt-4 bg-white rounded shadow-sm border border-light">
                <h1 class="text-muted mb-3"><i class="fas fa-folder-open fa-2x"></i></h1>
                <h3 class="text-muted font-weight-light">No strands defined yet</h3>
                <p class="text-muted">You haven't defined any Strands for this subject. Use the form on the left to add one.</p>
                <div class="mt-4 p-3 bg-light rounded d-inline-block text-left">
                    <strong>Example:</strong><br>
                    @term('subject'): <em>Mathematics</em><br>
                    Strand: <em>Numbers</em>
                </div>
            </div>
        @else
            <h5 class="text-muted font-weight-bold mb-3 text-uppercase">3. Manage Strands</h5>
            @foreach($strands as $strand)
            <div class="card shadow-sm mb-4 border-0" style="border-left: 4px solid #007bff !important;">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-primary mb-0"><i class="fas fa-stream"></i> {{ $strand->name }}</h3>
                    <div class="card-tools">
                        <a href="{{ route('school.cbc.strands.show', $strand) }}" class="btn btn-sm btn-outline-info rounded-pill px-3"><i class="fas fa-eye"></i> Manage Sub-Strands</a>
                        <form method="POST" action="{{ route('school.cbc.strands.destroy', $strand) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this strand and all its sub-strands? This action cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-pill"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th width="30%">Sub-Strand</th>
                                <th width="45%">Learning Outcome</th>
                                <th width="25%">Rubric Definition</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($strand->subStrands as $sub)
                            <tr>
                                <td class="align-middle font-weight-bold">{{ $sub->name }}</td>
                                <td class="align-middle text-muted"><small>{{ Str::limit($sub->learning_outcome, 80) }}</small></td>
                                <td class="align-middle">
                                    <div class="d-flex justify-content-between text-xs mb-1">
                                        <span class="text-success" title="Exceeding Expectation (4): {{ $sub->rubric_4 }}"><i class="fas fa-circle"></i> 4</span>
                                        <span class="text-info" title="Meeting Expectation (3): {{ $sub->rubric_3 }}"><i class="fas fa-circle"></i> 3</span>
                                        <span class="text-warning" title="Approaching Expectation (2): {{ $sub->rubric_2 }}"><i class="fas fa-circle"></i> 2</span>
                                        <span class="text-danger" title="Below Expectation (1): {{ $sub->rubric_1 }}"><i class="fas fa-circle"></i> 1</span>
                                    </div>
                                    <div class="progress progress-xs">
                                        <div class="progress-bar bg-success" style="width: 25%"></div>
                                        <div class="progress-bar bg-info" style="width: 25%"></div>
                                        <div class="progress-bar bg-warning" style="width: 25%"></div>
                                        <div class="progress-bar bg-danger" style="width: 25%"></div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted bg-light">
                                    <i class="fas fa-info-circle mb-2"></i><br>
                                    No sub-strands added yet. Click <strong>Manage Sub-Strands</strong> to add them.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        @endif
    </div>
</div>
@stop
