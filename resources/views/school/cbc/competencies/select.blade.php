@extends('adminlte::page')
@section('title', 'Competency Assessment — Select')

@section('content_header')
    <h1><i class="fas fa-clipboard-check"></i> Competency Assessment</h1>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Select @term('class') & @term('section')</h3></div>
            <div class="card-body">
                <form method="GET" action="{{ route('school.cbc.competencies.assess') }}">
                    <div class="form-group">
                        <label>@term('class') / @term('section') <span class="text-danger">*</span></label>
                        <select name="section_id" class="form-control select2" required>
                            <option value="">-- Select --</option>
                            @foreach($classes as $class)
                                @foreach($class->sections as $section)
                                    <option value="{{ $section->id }}">{{ $class->name }} - {{ $section->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-arrow-right"></i> Proceed</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
