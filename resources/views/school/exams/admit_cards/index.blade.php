@extends('adminlte::page')

@section('title', 'Bulk Download Admit Cards')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Bulk Download Admit Cards</h3>
        @if($selectedExam)
            <a href="{{ route('school.exams.admit-card-settings.edit', $selectedExam) }}" class="btn tpl-btn-ghost btn-sm">
                <i class="fas fa-cog"></i> Admit Card Settings
            </a>
        @endif
    </div>
@stop

@section('content')

@if($selectedExam)
    @php($acs = $selectedExam->admitCardSetting)
    @php($acNotReleased = $acs && !$acs->is_released)
    {{-- Soft tpl status banner: amber = not released (needs attention),
        green = released/visible. Ghost button reads clearly on the light tint. --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3"
         style="gap:10px; border-radius:8px; padding:12px 16px;
                background: {{ $acNotReleased ? 'var(--tpl-amber-soft)' : 'var(--tpl-green-soft)' }};
                border-left: 4px solid {{ $acNotReleased ? 'var(--tpl-amber)' : 'var(--tpl-green-2)' }};">
        <span style="color: {{ $acNotReleased ? 'var(--tpl-amber)' : 'var(--tpl-green)' }}; font-size:.9rem;">
            @if(!$acs)
                <i class="fas fa-unlock mr-1"></i> <strong>Released (default).</strong> No settings configured — admit cards are visible to parents with no lock.
            @elseif(!$acs->is_released)
                <i class="fas fa-lock mr-1"></i> <strong>Not released to parents.</strong> The office can still print below.
            @else
                <i class="fas fa-unlock-alt mr-1"></i> <strong>Released to parents.</strong>
                @if($acs->fee_lock_mode !== 'off') Fee lock: <strong>{{ ucfirst($acs->fee_lock_mode) }}</strong> (max due {{ config('school.currency_symbol','₹') }}{{ number_format((float)$acs->max_allowed_due, 2) }}). @endif
            @endif
        </span>
        <a href="{{ route('school.exams.admit-card-settings.edit', $selectedExam) }}" class="btn btn-sm tpl-btn-ghost"><i class="fas fa-cog mr-1"></i> Configure</a>
    </div>
@endif

<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-filter"></i> Select Criteria</h5>
    </div>
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('school.admit-cards.index') }}" id="filter-form" class="tpl-form">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="exam_id">Exam <span class="text-danger">*</span></label>
                        <select name="exam_id" id="exam_id" class="form-control select2" required>
                            <option value="">Select Exam</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}" {{ $selectedExamId == $exam->id ? 'selected' : '' }}>
                                    {{ $exam->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="class_id">@term('class') <span class="text-danger">*</span></label>
                        <select name="class_id" id="class_id" class="form-control select2" required onchange="getSections()">
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ $selectedClassId == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="section_id">@term('section') <span class="text-danger">*</span></label>
                        <select name="section_id" id="section_id" class="form-control select2" required>
                            <option value="">Select @term('section')</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" {{ $selectedSectionId == $section->id ? 'selected' : '' }}>
                                    {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group" style="margin-top: 32px;">
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search"></i> Search</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if($selectedExamId && $selectedClassId && $selectedSectionId)
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-users"></i> Student List</h5>
        @if(count($students) > 0)
        <form action="{{ route('school.admit-cards.download') }}" method="POST" target="_blank">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
            <button type="submit" class="btn btn-success btn-sm">
                <i class="fas fa-download"></i> Bulk Download Admit Cards
            </button>
        </form>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table tpl-table">
            <thead>
                <tr>
                    <th>Admission No</th>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Father Name</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                @php($gate = $student->gate ?? null)
                @php($isHeld = isset($holds[$student->id]))
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td>{{ $student->roll_no }}</td>
                    <td>{{ $student->full_name }}</td>
                    <td>{{ $student->father_name }}</td>
                    <td class="text-danger">{{ config('school.currency_symbol', '₹') }}{{ number_format($student->studentFees->sum('due_amount'), 2) }}</td>
                    <td>
                        @if($gate && $gate->allowed)
                            <span class="badge badge-success">Available</span>
                            @if($gate->code === 'fee_due_override')<br><small class="text-warning">override</small>@endif
                        @elseif($gate)
                            <span class="badge badge-danger" title="{{ $gate->reason }}">Locked</span>
                            <br><small class="text-muted">{{ \Illuminate\Support\Str::limit($gate->reason, 40) }}</small>
                        @else
                            <span class="badge badge-secondary">—</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('school.collect-fees.index', ['admission_no' => $student->admission_no]) }}" class="btn btn-warning btn-sm" target="_blank" title="Collect Fees">
                            <i class="fas fa-rupee-sign"></i>
                        </a>
                        <form action="{{ route('school.admit-cards.toggle-hold') }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <button type="submit" class="btn btn-sm {{ $isHeld ? 'btn-secondary' : 'btn-outline-danger' }}"
                                title="{{ $isHeld ? 'Release hold' : 'Place on hold' }}">
                                <i class="fas {{ $isHeld ? 'fa-unlock' : 'fa-ban' }}"></i> {{ $isHeld ? 'Release' : 'Hold' }}
                            </button>
                        </form>
                        <form action="{{ route('school.admit-cards.download') }}" method="POST" target="_blank" class="d-inline">
                            @csrf
                            <input type="hidden" name="exam_id" value="{{ $selectedExamId }}">
                            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <button type="submit" class="btn btn-primary btn-sm" title="Generate Admit Card">
                                <i class="fas fa-print"></i> Generate
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center">No students found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@stop

@section('js')
<script>
    function getSections() {
        var classId = $('#class_id').val();
        if(classId) {
            $.ajax({
                url: '/school/get-sections/' + classId,
                type: 'GET',
                success: function(data) {
                    $('#section_id').empty();
                    $('#section_id').append('<option value="">Select @term('section')</option>');
                    $.each(data, function(key, value) {
                        $('#section_id').append('<option value="'+ value.id +'">'+ value.name +'</option>');
                    });
                }
            });
        } else {
            $('#section_id').empty();
            $('#section_id').append('<option value="">Select @term('section')</option>');
        }
    }
</script>
@stop
