@extends('adminlte::page')
@section('title', 'Events & Holidays')
@section('plugins.Datatables', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Events &amp; Holidays</h3>
    <small class="text-muted">School calendar entries shown to parents and staff</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.events.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Event/Holiday
    </a>
</div>

<table id="events-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Title</th>
            <th>Type</th>
            <th>Audience</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Social</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('css')
<style>
    .event-title { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#events-table', {
            tplTitle: '<i class="fas fa-calendar-alt"></i> Event List',
            tplView: {
                key: 'school-events',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.title || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Type</span><div class="tpl-gc-value">' + (d.type_badge || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Audience</span><div class="tpl-gc-value">' + (d.audience || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Dates</span><div class="tpl-gc-value">' + (d.start_date || '') + ' – ' + (d.end_date || '') + '</div></div>' +
                        (d.social ? '<div class="tpl-gc-field"><span class="tpl-gc-label">Social</span><div class="tpl-gc-value">' + d.social + '</div></div>' : '') +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.events.data') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
                { data: 'title', name: 'title', className: 'event-title' },
                { data: 'type_badge', name: 'type' },
                { data: 'audience', name: 'eventable_type' },
                { data: 'start_date', name: 'start_date', className: 'text-nowrap' },
                { data: 'end_date', name: 'end_date', className: 'text-nowrap' },
                { data: 'social', name: 'social', orderable: false, searchable: false },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[4, 'desc']],
            language: { searchPlaceholder: 'Search events…' }
        });
    });
</script>
@stop
