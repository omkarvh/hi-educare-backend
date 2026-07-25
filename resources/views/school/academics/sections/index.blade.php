@extends('adminlte::page')

@section('title', terms('section'))

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'sections'])
@include('school.partials._alerts')

<table id="sections-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th style="width: 50px;">ID</th>
            <th>@term('section') Name</th>
            <th>@term('class')</th>
            <th>@term('section') In-charge</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#sections-table', {
            tplTitle: '<i class="fas fa-users"></i> All @terms('section')',
            tplView: {
                key: 'school-sections',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.name || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">@term('class')</span><div class="tpl-gc-value">' + (d.class_name || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">In-charge</span><div class="tpl-gc-value">' + (d.coordinator || '-') + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.sections.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'class_name', name: 'schoolClass.name' },
                { data: 'coordinator', name: 'coordinator', orderable: false, searchable: false },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[0, 'asc']],
            language: { searchPlaceholder: 'Search @terms('section')…' }
        });
    });
</script>
@stop
