@extends('adminlte::page')
@section('title', 'Grade Assessment: ' . $assessment->assessment_name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-edit mr-2"></i>{{ $assessment->assessment_name }}</h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('school.cbc.assessments.index') }}">Assessments</a></li>
            <li class="breadcrumb-item active">Grade</li>
        </ol>
    </nav>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-12">
        {{-- Info Header Card --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-3">
                <div class="row align-items-center">
                    <div class="col-md-3 border-right">
                        <small class="text-muted d-block text-uppercase font-weight-bold">@term('class')</small>
                        <span class="h6 mb-0">{{ $assessment->section->schoolClass->name }} - {{ $assessment->section->name }}</span>
                    </div>
                    <div class="col-md-3 border-right">
                        <small class="text-muted d-block text-uppercase font-weight-bold">@term('subject')</small>
                        <span class="h6 mb-0 text-primary">{{ $assessment->subject->name }}</span>
                    </div>
                    <div class="col-md-3 border-right">
                        <small class="text-muted d-block text-uppercase font-weight-bold">Date</small>
                        <span class="h6 mb-0">{{ \Carbon\Carbon::parse($assessment->assessment_date)->format('d M, Y') }}</span>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle btn-block shadow-sm" type="button" id="outcomeDropdown" data-toggle="dropdown">
                                <i class="fas fa-list-ol mr-2"></i> {{ $activeSubStrand ? Str::limit($activeSubStrand->name, 25) : 'Select Outcome' }}
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow border-0" style="width: 300px; max-height: 400px; overflow-y: auto;">
                                <h6 class="dropdown-header">Learning Outcomes / Sub-Strands</h6>
                                @foreach($strands as $strand)
                                    <div class="dropdown-divider"></div>
                                    <span class="dropdown-item disabled font-weight-bold py-1 bg-light">{{ $strand->name }}</span>
                                    @foreach($strand->subStrands as $sub)
                                        <a class="dropdown-item py-2 {{ $activeSubStrand && $activeSubStrand->id == $sub->id ? 'active' : '' }}" 
                                           href="{{ route('school.cbc.assessments.grade', $assessment) }}?sub_strand_id={{ $sub->id }}">
                                            <i class="fas fa-angle-right mr-2 small text-muted"></i>{{ $sub->name }}
                                        </a>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(!$activeSubStrand)
            <div class="alert alert-warning shadow-sm border-0">
                <i class="fas fa-exclamation-triangle mr-2"></i> Please select a Learning Outcome / Sub-Strand from the dropdown above to start grading.
            </div>
        @else
            {{-- Rubric Legend Card --}}
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header border-0 pb-0">
                    <h3 class="card-title font-weight-bold text-muted text-uppercase small">Current Learning Outcome Description</h3>
                </div>
                <div class="card-body">
                    <h5 class="font-weight-bold mb-3">{{ $activeSubStrand->name }}</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-box bg-success shadow-none mb-2" style="min-height: 80px;">
                                <span class="info-box-icon"><i class="fas fa-star text-white-50"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text font-weight-bold">Level 4 (Exceeding)</span>
                                    <span class="small opacity-75">{{ $activeSubStrand->rubric_4 ?: 'Exceeds expected outcome' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-primary shadow-none mb-2" style="min-height: 80px;">
                                <span class="info-box-icon"><i class="fas fa-thumbs-up text-white-50"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text font-weight-bold">Level 3 (Meeting)</span>
                                    <span class="small opacity-75">{{ $activeSubStrand->rubric_3 ?: 'Meets expected outcome' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-warning shadow-none mb-2" style="min-height: 80px;">
                                <span class="info-box-icon"><i class="fas fa-exclamation-circle text-white-50"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text font-weight-bold text-dark">Level 2 (Approaching)</span>
                                    <span class="small text-dark opacity-75">{{ $activeSubStrand->rubric_2 ?: 'Approaching expected outcome' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-danger shadow-none mb-2" style="min-height: 80px;">
                                <span class="info-box-icon"><i class="fas fa-times-circle text-white-50"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text font-weight-bold">Level 1 (Below)</span>
                                    <span class="small opacity-75">{{ $activeSubStrand->rubric_1 ?: 'Below expected outcome' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Grading Form --}}
            <form method="POST" action="{{ route('school.cbc.assessments.store-marks', $assessment) }}" enctype="multipart/form-data">
                @csrf
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white">
                        <h3 class="card-title font-weight-bold"><i class="fas fa-users mr-2 text-primary"></i>Student List</h3>
                        <div class="card-tools">
                            <button type="submit" class="btn btn-primary px-4 shadow-sm"><i class="fas fa-save mr-2"></i>Save Assessment</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 250px;">Student</th>
                                        <th style="width: 320px;" class="text-center">Performance Rating</th>
                                        <th>Teacher Comment</th>
                                        <th style="width: 200px;">Evidence (Portfolio)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($students as $index => $student)
                                    @php
                                        $existing = $existingRecords->get($student->id);
                                    @endphp
                                    <tr>
                                        <td class="align-middle">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle mr-3 bg-light text-primary font-weight-bold border d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 50%;">
                                                    {{ strtoupper(substr($student->first_name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="font-weight-bold mb-0">{{ $student->full_name }}</div>
                                                    <small class="text-muted">{{ $student->admission_no }}</small>
                                                </div>
                                            </div>
                                            <input type="hidden" name="records[{{ $index }}][student_id]" value="{{ $student->id }}">
                                            <input type="hidden" name="records[{{ $index }}][sub_strand_id]" value="{{ $activeSubStrand->id }}">
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                                @for($i = 1; $i <= 4; $i++)
                                                <label class="btn btn-outline-{{ $i == 4 ? 'success' : ($i == 3 ? 'primary' : ($i == 2 ? 'warning' : 'danger')) }} px-3 py-2 btn-rating {{ $existing && $existing->rating == $i ? 'active' : '' }}" style="min-width: 60px;">
                                                    <input type="radio" name="records[{{ $index }}][rating]" value="{{ $i }}" {{ $existing && $existing->rating == $i ? 'checked' : '' }}> {{ $i }}
                                                </label>
                                                @endfor
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            <textarea name="records[{{ $index }}][teacher_comment]" class="form-control form-control-sm border-0 bg-light" rows="1" placeholder="Add remarks...">{{ $existing?->teacher_comment }}</textarea>
                                        </td>
                                        <td class="align-middle">
                                            <div class="custom-file custom-file-sm">
                                                <input type="file" name="records[{{ $index }}][portfolio_file]" class="custom-file-input" id="file_{{ $student->id }}">
                                                <label class="custom-file-label text-truncate" for="file_{{ $student->id }}">Upload Evidence</label>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-right">
                        <button type="submit" class="btn btn-primary px-5 py-2 shadow"><i class="fas fa-save mr-2"></i>Save All Assessment Marks</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

<style>
    .btn-group-toggle .btn input[type="radio"] { position: absolute; clip: rect(0,0,0,0); pointer-events: none; }
    .btn-rating.active { color: #fff !important; }
    .btn-rating.btn-outline-success.active { background-color: #28a745; }
    .btn-rating.btn-outline-primary.active { background-color: #007bff; }
    .btn-rating.btn-outline-warning.active { background-color: #ffc107; color: #333 !important; }
    .btn-rating.btn-outline-danger.active { background-color: #dc3545; }
    
    .table-hover tbody tr:hover { background-color: rgba(0,123,255,0.05); }
    .custom-file-sm .custom-file-label { height: calc(1.5em + 0.5rem + 2px); padding: 0.25rem 0.5rem; font-size: 0.875rem; }
    .custom-file-sm .custom-file-label::after { height: calc(1.5em + 0.5rem); padding: 0.25rem 0.5rem; line-height: 1.5; content: "Browse"; }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Update file name on selection
        $('.custom-file-input').on('change', function() {
            let fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').addClass("selected").html(fileName);
        });

        // Add some visual feedback for ratings on click
        $('.btn-rating').on('click', function() {
            $(this).parent().find('.btn-rating').removeClass('active');
            $(this).addClass('active');
        });

        // Auto-expand textarea on focus
        $('textarea').on('focus', function() {
            $(this).attr('rows', 2);
        }).on('blur', function() {
            if ($(this).val() === '') {
                $(this).attr('rows', 1);
            }
        });
    });
</script>
@stop

