@extends('adminlte::page')

@section('title', 'Exam Schedule & Marks Setup')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="m-0 text-dark font-weight-bold">Exam Schedule & Marks Setup</h3>
    <button type="button" class="btn btn-outline-info bg-white shadow-sm" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1 text-info"></i> How Setup Works
    </button>
</div>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <button type="button" class="close text-white" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            <button type="button" class="close text-white" data-dismiss="alert"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    
    <div class="card card-outline card-info shadow-sm">
        <div class="card-header border-bottom-0 pb-0">
            <h3 class="card-title text-info font-weight-bold"><i class="fas fa-search mr-2"></i> Select Exam & @term('class')</h3>
        </div>
        <form method="GET" action="{{ route('school.exam-schedule.index') }}">
            <div class="card-body pt-3 pb-2">
                <div class="row">
                    <div class="form-group col-md-6">
                        <label>Exam <span class="text-danger">*</span></label>
                        <select name="exam_id" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Select Exam --</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}" {{ request('exam_id') == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>@term('class') <span class="text-danger">*</span></label>
                        <select name="class_id" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Select @term('class') --</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if($selectedClass)
    <form action="{{ route('school.exam-schedule.store') }}" method="POST">
        @csrf
        <input type="hidden" name="exam_id" value="{{ request('exam_id') }}">
        <input type="hidden" name="class_id" value="{{ request('class_id') }}">
        <div class="card card-outline card-primary shadow-sm mt-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold"><i class="fas fa-clipboard-list text-primary mr-2"></i> Setup configuration for {{ $selectedClass->name }}</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead class="bg-info text-white">
                            <tr>
                                <th style="width: 15%;" class="align-middle">@term('subject')</th>
                                <th style="width: 50%;">Marks Distribution (Components)</th>
                                <th>Exam Date & Time Setup</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($selectedClass->subjects as $subject)
                            <tr>
                                <td class="align-middle">
                                    <h6 class="font-weight-bold mb-0 text-dark">{{ $subject->name }}</h6>
                                </td>
                                <td>
                                    <table class="table table-sm table-borderless mb-2 w-100">
                                        <tbody id="distribution-body-{{ $subject->id }}">
                                            @if(isset($distributions[$subject->id]))
                                                @foreach($distributions[$subject->id] as $dist)
                                                <tr>
                                                    <td width="40%">
                                                        <select name="distribution[{{ $subject->id }}][{{ $dist->id }}][exam_type_id]" class="form-control form-control-sm">
                                                            @foreach($examTypes as $type)
                                                            <option value="{{ $type->id }}" {{ $dist->exam_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td width="25%"><input type="number" name="distribution[{{ $subject->id }}][{{ $dist->id }}][max_marks]" class="form-control form-control-sm" placeholder="Max Marks" value="{{ $dist->max_marks }}"></td>
                                                    <td width="25%"><input type="number" name="distribution[{{ $subject->id }}][{{ $dist->id }}][passing_marks]" class="form-control form-control-sm" placeholder="Pass Marks" value="{{ $dist->passing_marks }}"></td>
                                                    <td width="10%" class="text-right"><button type="button" class="btn btn-sm btn-danger shadow-sm remove-dist-row" title="Remove Component"><i class="fas fa-times"></i></button></td>
                                                </tr>
                                                @endforeach
                                            @endif
                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-sm btn-outline-success font-weight-bold shadow-sm add-distribution-btn" data-subject-id="{{ $subject->id }}">
                                        <i class="fas fa-plus-circle mr-1"></i> Add Mark Component
                                    </button>
                                </td>
                                <td class="bg-light">
                                    @php $entry = $schedule->get($subject->id); @endphp
                                    <div class="input-group input-group-sm mb-2 shadow-sm">
                                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="far fa-calendar-alt text-primary"></i></span></div>
                                        <input type="date" name="schedule[{{ $subject->id }}][exam_date]" class="form-control form-control-sm" value="{{ optional($entry)->exam_date ? \Carbon\Carbon::parse($entry->exam_date)->format('Y-m-d') : '' }}" title="Exam Date">
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="input-group input-group-sm mb-2 shadow-sm">
                                                <div class="input-group-prepend"><span class="input-group-text bg-white border-right-0"><small class="font-weight-bold text-muted">Start</small></span></div>
                                                <input type="time" name="schedule[{{ $subject->id }}][start_time]" class="form-control border-left-0 pl-1" value="{{ optional($entry)->start_time ? \Carbon\Carbon::parse($entry->start_time)->format('H:i') : '' }}">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="input-group input-group-sm mb-2 shadow-sm">
                                                <div class="input-group-prepend"><span class="input-group-text bg-white border-right-0"><small class="font-weight-bold text-muted">End</small></span></div>
                                                <input type="time" name="schedule[{{ $subject->id }}][end_time]" class="form-control border-left-0 pl-1" value="{{ optional($entry)->end_time ? \Carbon\Carbon::parse($entry->end_time)->format('H:i') : '' }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="input-group input-group-sm shadow-sm">
                                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-door-open text-muted"></i></span></div>
                                        <input type="text" name="schedule[{{ $subject->id }}][room_number]" class="form-control form-control-sm" placeholder="Room No. (Optional)" value="{{ optional($entry)->room_number }}">
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted"><i class="fas fa-book-open fa-2x mb-3 d-block mx-auto text-light"></i> No subjects are currently assigned to this class.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-right py-3 border-top">
                <button type="submit" class="btn btn-primary btn-lg shadow-sm px-5"><i class="fas fa-save mr-2"></i> Save All Setup Configurations</button>
            </div>
        </div>
    </form>
    @endif

<!-- Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-cogs text-info mr-2"></i> Understanding Exam Setup</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">
        
        <p class="lead text-dark mb-4">This master interface serves a highly efficient dual-purpose role. It allows you to simultaneously configure <strong>WHEN</strong> an exam takes place, and exactly <strong>HOW</strong> its marks are structured for the report card.</p>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-primary border-bottom pb-2"><i class="fas fa-puzzle-piece mr-2"></i> Marks Distribution (Components)</h6>
                        <p class="text-sm mb-0 text-muted">"Science" isn't strictly a single 100-mark paper anymore. It might actually consist of a Theory paper (Max 80) and a Practical lab (Max 20). 
                        <br><br>
                        By clicking <strong>"+ Add Mark Component"</strong>, you can split a single subject into as many distinct grading components as necessary. This determines exactly how columns render on the final Marksheet.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-success border-bottom pb-2"><i class="far fa-calendar-check mr-2"></i> The Exam Schedule</h6>
                        <p class="text-sm mb-0 text-muted">While defining the Date, Start Time, and Room Number might feel strictly optional, filling them out unlocks massive platform advantages. 
                        <br><br>
                        When dates are populated, the system can automatically generate beautiful <strong>Exam Admit Cards</strong> and publish dynamic <strong>Date Sheets</strong> directly to the parents' Mobile App!</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-info shadow-sm mt-2">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-info border-bottom pb-2"><i class="fas fa-sitemap mr-2"></i> Missing a Component Name in the Dropdown?</h6>
                <p class="text-sm mb-0 text-dark">
                    The dropdown under Marks Distribution (Theory, Practical, Viva, etc.) pulls directly from the <strong>"Exam Types"</strong> database. If you require a completely new component (e.g., "Art Portfolio"), you must exit this screen and create it in the <strong>Exam Types</strong> menu first.
                </p>
            </div>
        </div>

      </div>
      <div class="modal-footer pb-3 border-top-0 d-flex justify-content-center">
        <button type="button" class="btn btn-secondary px-5 shadow-sm" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    // This is the template for a new distribution row
    var examTypesOptions = `@foreach($examTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach`;
    
    // Handle the "Add Mark Component" button click
    $('.add-distribution-btn').click(function() {
        var subjectId = $(this).data('subject-id');
        var timestamp = new Date().getTime(); // Unique key for the new row
        var newRow = `
            <tr>
                <td>
                    <select name="distribution[${subjectId}][new_${timestamp}][exam_type_id]" class="form-control form-control-sm">
                        ${examTypesOptions}
                    </select>
                </td>
                <td><input type="number" name="distribution[${subjectId}][new_${timestamp}][max_marks]" class="form-control form-control-sm" placeholder="Max Marks"></td>
                <td><input type="number" name="distribution[${subjectId}][new_${timestamp}][passing_marks]" class="form-control form-control-sm" placeholder="Pass Marks"></td>
                <td><button type="button" class="btn btn-sm btn-danger remove-dist-row">X</button></td>
            </tr>
        `;
        $('#distribution-body-' + subjectId).append(newRow);
    });

    // Handle the "Remove" button click for any distribution row
    $(document).on('click', '.remove-dist-row', function() {
        $(this).closest('tr').remove();
    });
});
</script>
@stop