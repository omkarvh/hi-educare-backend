@extends('adminlte::page')

@section('title', 'Disabled Students')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Disabled Students</h3>
        <small class="text-muted">Students marked inactive / left — re-enable to restore access</small>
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
            <th>Status</th>
            <th>Reason</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($disabledStudents as $student)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>{{ $student->admission_no }}</td>
            <td class="ds-name">{{ $student->first_name }} {{ $student->last_name }}</td>
            <td><span class="tpl-chip is-muted">{{ ucfirst($student->status) }}</span></td>
            <td>{{ $student->reason_for_leaving ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <form action="{{ route('school.students.update-status', $student->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to re-enable this student?');">
                    @csrf
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-sm tpl-btn-ghost" title="Re-enable this student">
                        <i class="fas fa-undo mr-1"></i> Re-Enable
                    </button>
                </form>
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
        tplTitle: '<i class="fas fa-user-slash"></i> All Disabled Students',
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
