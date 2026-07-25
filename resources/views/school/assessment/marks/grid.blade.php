@extends('adminlte::page')

@section('title', 'Mark Entry')

@section('content_header')@stop

@section('content')
    @include('school.assessment.partials.header', ['activeTab' => 'assessments'])
    @include('school.assessment.partials.flash')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="m-0"><i class="fas fa-table mr-2 text-primary"></i>{{ $assessment->title }}</h4>
        <a href="{{ route('school.assessment.assessments.show', $assessment) }}" class="btn btn-sm btn-default"><i class="fas fa-arrow-left mr-1"></i> Back</a>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <span class="text-muted">{{ optional($assessment->subject)->name }} ·
                    {{ optional($assessment->schoolClass)->name }}@if($assessment->section)/{{ $assessment->section->name }}@endif ·
                    {{ $occurrence->scheduled_date->format('d M Y') }}</span>
                <span class="badge badge-{{ $occurrence->status->color() }} ml-2">{{ $occurrence->status->label() }}</span>
            </div>
            <div>
                @if($canEnter)
                    <span class="badge badge-info"><i class="fas fa-bolt"></i> Autosave on</span>
                @else
                    <span class="badge badge-secondary"><i class="fas fa-lock"></i> Read-only</span>
                @endif
            </div>
        </div>

        <div class="card-body">
            @if($occurrence->isLocked())
                <div class="alert alert-secondary border">
                    <i class="fas fa-lock"></i> This sitting is <strong>{{ $occurrence->status->label() }}</strong> — marks are read-only.
                    @can('publish', $occurrence) Use <em>Reopen</em> on the assessment page to edit. @endcan
                </div>
            @endif

            <div class="d-flex justify-content-between flex-wrap mb-3">
                <div>
                    @if($canEnter)
                        <form action="{{ route('school.assessment.occurrences.bulk', $occurrence) }}" method="POST" class="d-inline" onsubmit="return confirm('Set all blank entries to zero?');">
                            @csrf <input type="hidden" name="action" value="zero_blanks">
                            <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-fill-drip mr-1"></i> Zero blanks</button>
                        </form>
                        <form action="{{ route('school.assessment.occurrences.bulk', $occurrence) }}" method="POST" class="d-inline" onsubmit="return confirm('Mark every student absent?');">
                            @csrf <input type="hidden" name="action" value="mark_all_absent">
                            <button class="btn btn-sm btn-outline-warning"><i class="fas fa-user-slash mr-1"></i> Mark all absent</button>
                        </form>
                    @endif
                </div>
                <div>
                    <a href="{{ route('school.assessment.occurrences.marksheet', $occurrence) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-pdf mr-1"></i> Marksheet</a>
                    @can('publish', $occurrence)
                        @unless($occurrence->isLocked())
                            <form action="{{ route('school.assessment.occurrences.publish', $occurrence) }}" method="POST" class="d-inline" onsubmit="return confirm('Publish results for this sitting?');">
                                @csrf <button class="btn btn-sm btn-success"><i class="fas fa-check mr-1"></i> Publish</button>
                            </form>
                        @endunless
                    @endcan
                </div>
            </div>

            <table class="table table-bordered table-striped mb-0">
                <thead>
                    <tr>
                        <th style="width:55%">Student</th>
                        <th class="text-center" style="width:25%">Marks <small class="text-muted">/ {{ rtrim(rtrim(number_format($assessment->total_marks, 2), '0'), '.') }}</small></th>
                        <th class="text-center" style="width:20%">Absent</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        @php($result = $results->get($student->id))
                        @php($isAbsent = $result && $result->attendance_status === 'absent')
                        <tr>
                            <td>
                                <strong>{{ $student->full_name }}</strong>
                                <small class="text-muted d-block">Roll: {{ $student->roll_no ?? '—' }} · Adm: {{ $student->admission_no ?? '—' }}</small>
                            </td>
                            <td class="text-center">
                                <input type="number" step="0.01" min="0" max="{{ $assessment->total_marks }}"
                                       class="form-control form-control-sm mark-input mx-auto" style="width:100px"
                                       data-student-id="{{ $student->id }}"
                                       value="{{ $result && !$isAbsent ? $result->marks_obtained : '' }}"
                                       {{ (!$canEnter || $isAbsent) ? 'disabled' : '' }}>
                            </td>
                            <td class="text-center">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input absent-check" id="abs-{{ $student->id }}"
                                           data-student-id="{{ $student->id }}"
                                           {{ $isAbsent ? 'checked' : '' }} {{ $canEnter ? '' : 'disabled' }}>
                                    <label class="custom-control-label" for="abs-{{ $student->id }}"></label>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No students enrolled for this class/section in the current session.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop

@push('js')
<script>
    $(function () {
        const saveUrl = '{{ route('school.assessment.occurrences.marks.save', $occurrence) }}';
        const token = '{{ csrf_token() }}';

        function save($input, studentId, marks, attendance) {
            $input.addClass('border-warning');
            $.ajax({
                url: saveUrl, method: 'POST',
                data: { _token: token, student_id: studentId, marks_obtained: marks, attendance: attendance },
                success: function () {
                    $input.removeClass('border-warning is-invalid').addClass('is-valid');
                    setTimeout(() => $input.removeClass('is-valid'), 1200);
                },
                error: function (xhr) {
                    $input.removeClass('border-warning is-valid').addClass('is-invalid');
                    const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not save.';
                    if (window.toastr) toastr.error(msg); else alert(msg);
                }
            });
        }

        $(document).on('keydown', '.mark-input', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); $(this).blur(); }
        });

        $(document).on('change', '.mark-input', function () {
            const $i = $(this);
            save($i, $i.data('student-id'), $i.val(), 'present');
        });

        $(document).on('change', '.absent-check', function () {
            const studentId = $(this).data('student-id');
            const absent = $(this).is(':checked');
            const $mark = $('.mark-input[data-student-id="' + studentId + '"]');
            $mark.prop('disabled', absent);
            if (absent) $mark.val('');
            save($mark, studentId, absent ? null : $mark.val(), absent ? 'absent' : 'present');
        });
    });
</script>
<style>
    .mark-input.border-warning { border-width:2px !important; }
    .mark-input.is-valid { border-color:#28a745 !important; }
    .mark-input.is-invalid { border-color:#dc3545 !important; }
</style>
@endpush
