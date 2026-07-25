@extends('adminlte::page')

@section('title', 'Manage Periods')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'time-slots'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap: 8px;">
    <a href="{{ route('school.time-slots.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add New Period</a>
</div>

<table id="periods-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th style="width: 50px;">ID</th>
            <th>Name</th>
            <th>Type</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        function typeChip(label) {
            if (!label) return '-';
            var cls = /break/i.test(label) ? 'is-amber' : 'is-blue';
            return '<span class="tpl-chip ' + cls + '">' + label + '</span>';
        }

        tplDataTable('#periods-table', {
            tplTitle: '<i class="fas fa-clock"></i> All Periods',
            tplView: {
                key: 'school-time-slots',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.name || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Type</span><div class="tpl-gc-value">' + typeChip(d.type_label) + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Time</span><div class="tpl-gc-value">' + (d.start_time || '') + ' – ' + (d.end_time || '') + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.time-slots.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'type_label', name: 'type', orderable: false, render: function(data) { return typeChip(data); } },
                { data: 'start_time', name: 'start_time' },
                { data: 'end_time', name: 'end_time' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[0, 'asc']],
            language: { searchPlaceholder: 'Search periods…' }
        });
    });
</script>
@stop
