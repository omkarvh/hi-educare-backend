@extends('adminlte::page')
@section('title', 'CBC Reports')

@section('content_header')
    <h1><i class="fas fa-file-pdf"></i> CBC Reports</h1>
@stop

@section('content')

{{-- ═══ SUMMARY CARDS ═══ --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>{{ $totalAssessments }}</h3>
                <p>Total Assessments</p>
            </div>
            <div class="icon"><i class="fas fa-tasks"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ number_format($totalGradedRecords) }}</h3>
                <p>Graded Records</p>
            </div>
            <div class="icon"><i class="fas fa-check-double"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>{{ $totalCompetencies }}</h3>
                <p>Competencies Defined</p>
            </div>
            <div class="icon"><i class="fas fa-star"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3>{{ $totalStrands }}</h3>
                <p>Strands Configured</p>
            </div>
            <div class="icon"><i class="fas fa-stream"></i></div>
        </div>
    </div>
</div>

{{-- ═══ CLASS-WISE READINESS TABLE ═══ --}}
@if($sectionStats->count() > 0)
<div class="card card-outline card-success mb-4">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-check mr-2"></i>Report Readiness — @terms('class') with Graded Data</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>@term('class') / @term('section')</th>
                        <th class="text-center">Assessments</th>
                        <th class="text-center">@terms('subject')</th>
                        <th class="text-center">Students Graded</th>
                        <th class="text-center">Total Students</th>
                        <th class="text-center">Coverage</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sectionStats as $stat)
                    @php
                        $pct = $stat['total_students'] > 0
                            ? round(($stat['graded_students'] / $stat['total_students']) * 100)
                            : 0;
                        $badgeClass = $pct >= 80 ? 'success' : ($pct >= 50 ? 'warning' : 'danger');
                    @endphp
                    <tr>
                        <td><strong>{{ $stat['class_name'] }} - {{ $stat['section_name'] }}</strong></td>
                        <td class="text-center">{{ $stat['assessments'] }}</td>
                        <td class="text-center">{{ $stat['subjects'] }}</td>
                        <td class="text-center">
                            <span class="font-weight-bold text-{{ $badgeClass }}">{{ $stat['graded_students'] }}</span>
                        </td>
                        <td class="text-center">{{ $stat['total_students'] }}</td>
                        <td class="text-center" style="min-width: 120px;">
                            <div class="progress progress-sm mb-0" style="height: 18px; border-radius: 9px;">
                                <div class="progress-bar bg-{{ $badgeClass }}" style="width: {{ $pct }}%">
                                    <small class="font-weight-bold">{{ $pct }}%</small>
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            @if($pct >= 80)
                                <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Ready</span>
                            @elseif($pct >= 50)
                                <span class="badge badge-warning"><i class="fas fa-exclamation-triangle mr-1"></i>Partial</span>
                            @else
                                <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>Incomplete</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@else
<div class="callout callout-info">
    <h5><i class="fas fa-info-circle mr-2"></i>No Assessment Data Yet</h5>
    <p class="mb-0">No CBC assessments have been graded yet. Create assessments and grade students under <strong>CBC Assessments</strong> to see readiness data here.</p>
</div>
@endif

{{-- ═══ GENERATE FORMS ═══ --}}
<div class="row">
    <!-- Individual Report -->
    <div class="col-md-6">
        <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Generate Individual Student Report</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('school.cbc.cbcreports.generate') }}" target="_blank">
                    @csrf
                    <div class="form-group">
                        <label>@term('class') / @term('section') <span class="text-danger">*</span></label>
                        <select id="report-section" class="form-control select2" required>
                            <option value="">-- Select --</option>
                            @foreach($classes as $class)
                                @foreach($class->sections as $section)
                                    <option value="{{ $section->id }}">{{ $class->name }} - {{ $section->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="report-student" class="form-control" required>
                            <option value="">-- Select @term('section') First --</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-file-pdf"></i> Generate PDF Report</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Report -->
    <div class="col-md-6">
        <div class="card card-danger card-outline">
            <div class="card-header"><h3 class="card-title">Generate @term('class')-Wise Bulk Report</h3></div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Generate a single PDF file containing the reports for every student in a selected class/section.
                </div>
                <form method="POST" action="{{ route('school.cbc.cbcreports.generate') }}" target="_blank">
                    @csrf
                    <input type="hidden" name="student_id" value="all">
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
                    <button type="submit" class="btn btn-danger btn-block"><i class="fas fa-copy"></i> Generate Bulk PDF Report</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    $('#report-section').on('change', function() {
        let sectionId = $(this).val();
        let $studentSelect = $('#report-student');
        
        $studentSelect.empty().append('<option value="">Loading...</option>').trigger('change');
        
        if (!sectionId) { 
            $studentSelect.empty().append('<option value="">-- Select @term('section') First --</option>').trigger('change'); 
            return; 
        }
        
        $.ajax({
            url: `{{ url('school/get-students-by-section') }}/${sectionId}`,
            type: 'GET',
            success: function(students) {
                $studentSelect.empty().append('<option value="">-- Select --</option>');
                students.forEach(s => { 
                    $studentSelect.append(`<option value="${s.id}">${s.first_name} ${s.last_name} (${s.roll_no || ''})</option>`); 
                });
                $studentSelect.trigger('change'); // Tell select2 to update UI
            },
            error: function() {
                $studentSelect.empty().append('<option value="">Error loading students</option>').trigger('change');
            }
        });
    });
});
</script>
@stop
