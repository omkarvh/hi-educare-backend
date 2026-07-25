@extends('adminlte::page')

@section('title', 'Admission Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Admission Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Admissions</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.student-info.admission_report') }}" method="GET">
                <input type="hidden" name="filter" value="1">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">From Date</label>
                            <input type="date" name="start_date" class="form-control" value="{{ request('start_date', now()->startOfMonth()->format('Y-m-d')) }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">To Date</label>
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date', now()->format('Y-m-d')) }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">@term('class')</label>
                            <select name="class_id" id="class_id" class="form-control">
                                <option value="">All @terms('class')</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">@term('section')</label>
                            <select name="section_id" id="section_id" class="form-control">
                                <option value="">All @terms('section')</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">All</option>
                                <option value="Male" {{ request('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ request('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                <option value="Other" {{ request('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-search mr-1"></i> Generate Report
                        </button>
                        <a href="{{ route('school.reports.student-info.admission_report') }}" class="btn btn-default px-4 ml-2 border">
                            <i class="fas fa-undo mr-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($reportData)
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-chart-line mr-1"></i> Report Results
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.student-info.export_admission_report_excel', request()->all()) }}" class="btn btn-sm btn-success mr-2">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </a>
                    <a href="{{ route('school.reports.student-info.export_admission_report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead style="background-color: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                            <tr>
                                <th class="text-uppercase small font-weight-bold text-muted" style="width: 50px;">#</th>
                                <th class="text-uppercase small font-weight-bold text-muted">Admission Date</th>
                                <th class="text-uppercase small font-weight-bold text-muted">Admission No</th>
                                <th class="text-uppercase small font-weight-bold text-muted">Student Name</th>
                                <th class="text-uppercase small font-weight-bold text-muted">@term('class') (@term('section'))</th>
                                <th class="text-uppercase small font-weight-bold text-muted">Gender</th>
                                <th class="text-uppercase small font-weight-bold text-muted">Guardian Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['students'] as $student)
                                @php
                                    $currentSession = $student->sessions->first();
                                @endphp
                                <tr>
                                    <td class="align-middle text-muted">{{ $loop->iteration }}.</td>
                                    <td class="align-middle font-weight-bold text-dark">
                                        {{ $student->admission_date ? $student->admission_date->format('M d, Y') : 'N/A' }}
                                    </td>
                                    <td class="align-middle text-primary font-weight-bold">
                                        {{ $student->admission_no }}
                                    </td>
                                    <td class="align-middle">
                                        <div class="d-flex align-items-center">
                                            @if($student->photo)
                                                <img src="{{ \App\Support\Media::url($student->photo) }}" class="img-circle mr-2" alt="User Image" style="width: 30px; height: 30px; object-fit: cover;">
                                            @else
                                                <div class="img-circle bg-gray d-flex justify-content-center align-items-center mr-2" style="width: 30px; height: 30px;">
                                                    <i class="fas fa-user text-white" style="font-size: 12px;"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <span class="text-dark font-weight-bold d-block">{{ $student->first_name }} {{ $student->last_name }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge badge-info px-2 py-1">
                                            {{ $currentSession->schoolClass->name ?? 'N/A' }} ({{ $currentSession->section->name ?? 'N/A' }})
                                        </span>
                                    </td>
                                    <td class="align-middle">
                                        @if($student->gender == 'Male')
                                            <span class="text-primary"><i class="fas fa-mars"></i> Male</span>
                                        @elseif($student->gender == 'Female')
                                            <span class="text-pink"><i class="fas fa-venus"></i> Female</span>
                                        @else
                                            <span class="text-muted">Other</span>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        <span class="text-muted"><i class="fas fa-phone mr-1"></i> {{ $student->guardian_phone ?? $student->father_phone ?? 'N/A' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-users fa-3x mb-3 d-block text-light"></i>
                                        No admissions found matching your criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Showing <strong>{{ count($reportData['students']) }}</strong> total records</span>
                </div>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        $(document).ready(function() {
            function loadSections(classId, selectedSectionId = null) {
                if(classId) {
                    $.ajax({
                        url: '/school/academics/classes/' + classId + '/sections',
                        type: "GET",
                        dataType: "json",
                        success:function(data) {
                            $('#section_id').empty().append('<option value="">All @terms('section')</option>');
                            $.each(data, function(key, value) {
                                $('#section_id').append('<option value="'+ value.id +'" '+ (selectedSectionId == value.id ? 'selected' : '') +'>'+ value.name +'</option>');
                            });
                        }
                    });
                } else {
                    $('#section_id').empty().append('<option value="">All @terms('section')</option>');
                }
            }

            $('#class_id').on('change', function() {
                loadSections($(this).val());
            });

            // Initial load for validation errors or old input
            var oldClassId = '{{ request("class_id") }}';
            var oldSectionId = '{{ request("section_id") }}';
            if (oldClassId) {
                loadSections(oldClassId, oldSectionId);
            }
        });
    </script>
@stop
