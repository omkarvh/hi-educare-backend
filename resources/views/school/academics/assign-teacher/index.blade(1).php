@extends('adminlte::page')
@section('title', 'Assign Subject Teacher')
@section('content_header')<h3>Assign Subject Teacher</h3>@stop

@section('content')
    <form action="{{ route('school.assign-class-teacher.store') }}" method="POST">
        @csrf
        <div class="card">
            <div class="card-header"><h3 class="card-title">Assign Teachers to Subjects for each Class Section</h3></div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                
                @forelse ($classes as $class)
                    <div class="card card-outline card-primary mb-4">
                        <div class="card-header"><h3 class="card-title font-weight-bold">{{ $class->name }}</h3></div>
                        <div class="card-body p-0">
                            <table class="table table-responsive table-bordered">
                                @forelse($class->sections as $section)
                                    <thead class="thead-light">
                                        <tr>
                                            <th colspan="2">Section: {{ $section->name }}</th>
                                        </tr>
                                        <tr>
                                            <th style="width: 50%;">Subject</th>
                                            <th style="width: 50%;">Assign Teacher(s)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($class->subjects as $subject)
                                            <tr>
                                                <td>{{ $subject->name }}</td>
                                                <td>
                                                    @php
                                                        // Find the currently assigned teachers for this specific section and subject
                                                        $assignedTeacherIds = [];
                                                        if(isset($assignments[$section->id])) {
                                                            foreach($assignments[$section->id] as $assignment) {
                                                                if($assignment->subject_id == $subject->id) {
                                                                    $assignedTeacherIds[] = $assignment->staff_id;
                                                                }
                                                            }
                                                        }
                                                    @endphp
                                                    <div class="form-group">
                                                        {{-- We allow multiple teachers per subject using a select2 library --}}
                                                        <select name="assignments[{{ $section->id }}][{{ $subject->id }}][]" class="form-control select2" multiple="multiple">
                                                            @foreach ($teachers as $teacher)
                                                                <option value="{{ $teacher->id }}" {{ in_array($teacher->id, $assignedTeacherIds) ? 'selected' : '' }}>
                                                                    {{ $teacher->user->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="2" class="text-center">No subjects assigned to this class.</td></tr>
                                        @endforelse
                                    </tbody>
                                @empty
                                    <div class="p-3 text-center">No sections found for this class.</div>
                                @endforelse
                            </table>
                        </div>
                    </div>
                @empty
                    <p class="text-center">No classes found. Please create classes and sections first.</p>
                @endforelse
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">Save All Assignments</button>
            </div>
        </div>
    </form>
@stop

@section('plugins.Select2', true)

@section('js')
<script>
    $(document).ready(function() {
        // Initialize the Select2 library on all select elements with the 'select2' class
        $('.select2').select2({
            placeholder: "Select Teacher(s)",
            allowClear: true
        });
    });
</script>
@stop