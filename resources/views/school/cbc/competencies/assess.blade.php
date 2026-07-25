@extends('adminlte::page')
@section('title', 'Assess Competencies')

@section('content_header')
    <h1><i class="fas fa-clipboard-check"></i> Competency Scores — {{ $section->schoolClass->name }} / {{ $section->name }}</h1>
@stop

@section('content')
@if($competencies->isEmpty())
    <div class="callout callout-warning"><p>No competencies defined. <a href="{{ route('school.cbc.competencies.index') }}">Add or seed competencies first</a>.</p></div>
@else
<form method="POST" action="{{ route('school.cbc.competencies.store-scores') }}">
    @csrf
    <input type="hidden" name="academic_session_id" value="{{ $currentSession->id }}">
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th>Student</th>
                            @foreach($competencies as $comp)
                                <th class="text-center" title="{{ $comp->description }}">{{ Str::limit($comp->name, 18) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php $idx = 0; @endphp
                        @foreach($students as $student)
                        <tr>
                            <td class="text-nowrap">{{ $student->first_name }} {{ $student->last_name }}</td>
                            @foreach($competencies as $comp)
                                @php
                                    $key = $student->id . '_' . $comp->id;
                                    $existing = $existingScores->get($key);
                                @endphp
                                <td class="text-center" style="min-width:70px;">
                                    <input type="hidden" name="scores[{{ $idx }}][student_id]" value="{{ $student->id }}">
                                    <input type="hidden" name="scores[{{ $idx }}][competency_id]" value="{{ $comp->id }}">
                                    <select name="scores[{{ $idx }}][rating]" class="form-control form-control-sm">
                                        <option value="">-</option>
                                        @for($r = 1; $r <= 5; $r++)
                                            <option value="{{ $r }}" {{ ($existing?->rating == $r) ? 'selected' : '' }}>{{ $r }}</option>
                                        @endfor
                                    </select>
                                    @php $idx++; @endphp
                                </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Scores</button>
            <span class="text-muted ml-3">Rating: 1 (Lowest) to 5 (Highest)</span>
        </div>
    </div>
</form>
@endif
@stop
