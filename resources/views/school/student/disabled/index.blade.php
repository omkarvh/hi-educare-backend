@extends('adminlte::page')

@section('title', 'Disabled Students')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Off the Active Roll</h3>
        <small class="text-muted">Students on temporary hold, and students who have left</small>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<table id="disabled-students-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Adm No.</th>
            <th>Name</th>
            <th>Standing</th>
            <th>Left On</th>
            <th>Last {{ term('class') }}</th>
            <th>TC No.</th>
            <th>Reason / Note</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($disabledStudents as $student)
        @php $exited = $student->hasExited(); @endphp
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>{{ $student->admission_no }}</td>
            <td class="ds-name">{{ $student->first_name }} {{ $student->last_name }}</td>
            <td>
                @if ($exited)
                    <span class="badge badge-{{ \App\Models\Student::EXIT_TYPES[$student->exit_type]['badge'] ?? 'secondary' }}">
                        {{ \App\Models\Student::exitTypeLabel($student->exit_type) }}
                    </span>
                @else
                    <span class="tpl-chip is-muted"><i class="fas fa-pause-circle mr-1"></i> On hold</span>
                @endif
            </td>
            <td>{{ optional($student->leaving_date)->format('d M Y') ?: '—' }}</td>
            <td>{{ optional($student->exitClass)->name ?: '—' }}</td>
            <td>{{ $student->tc_number ?: '—' }}</td>
            <td>{{ $student->reason_for_leaving ?: '—' }}</td>
            <td class="text-right text-nowrap">
                @if ($exited)
                    @can('student.exit.manage')
                    {{-- An exit is reversible, but it is not the same act as re-enabling a
                         hold: it must also clear the exit record. The TC number is kept
                         on purpose so a printed certificate can never be re-issued to
                         someone else under the same number. --}}
                    <form action="{{ route('school.students.cancel-exit', $student->id) }}" method="POST" class="d-inline m-0"
                          onsubmit="return confirm('Cancel this exit and put the student back on the active roll?');">
                        @csrf
                        <button type="submit" class="btn btn-sm tpl-btn-ghost" title="Undo this exit">
                            <i class="fas fa-undo mr-1"></i> Cancel Exit
                        </button>
                    </form>
                    @endcan
                @else
                    <form action="{{ route('school.students.update-status', $student->id) }}" method="POST" class="d-inline m-0"
                          onsubmit="return confirm('Are you sure you want to re-enable this student?');">
                        @csrf
                        <input type="hidden" name="mode" value="reactivate">
                        <button type="submit" class="btn btn-sm tpl-btn-ghost" title="Re-enable this student">
                            <i class="fas fa-undo mr-1"></i> Re-Enable
                        </button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@stop

@section('css')
<style>
    .ds-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#disabled-students-table', {
        tplTitle: '<i class="fas fa-user-slash"></i> Students Off the Active Roll',
        tplView: { key: 'school-disabled-students' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search students…' }
    });
});
</script>
@stop
