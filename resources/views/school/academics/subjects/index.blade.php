@extends('adminlte::page')

@section('title', terms('subject'))

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'subjects'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap: 8px;">
    <a href="{{ route('school.subjects.bulk.create') }}" class="btn tpl-btn-ghost"><i class="fas fa-upload mr-1"></i> Bulk Import</a>
    <a href="{{ route('school.subjects.bulk.export') }}" class="btn tpl-btn-ghost"><i class="fas fa-download mr-1"></i> Export CSV</a>
</div>

<table id="subjects-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th style="width: 50px;">ID</th>
            <th>Name</th>
            <th>@term('subject') Code</th>
            <th>Type</th>
            <th>Group</th>
            <th>Available For</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        function typeChip(t) {
            if (!t) return '-';
            var v = String(t).toLowerCase();
            var label = v.charAt(0).toUpperCase() + v.slice(1);
            var cls = v === 'elective' ? 'is-violet' : 'is-indigo';
            return '<span class="tpl-chip ' + cls + '">' + label + '</span>';
        }

        tplDataTable('#subjects-table', {
            tplTitle: '<i class="fas fa-book"></i> All @terms('subject')',
            tplView: {
                key: 'school-subjects',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.name || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">@term('subject') Code</span><div class="tpl-gc-value">' + (d.subject_code || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Type</span><div class="tpl-gc-value">' + typeChip(d.type) + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Group</span><div class="tpl-gc-value">' + (d.elective_group_name || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Available For</span><div class="tpl-gc-value">' + (d.available_for || '-') + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.subjects.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'subject_code', name: 'subject_code' },
                { data: 'type', name: 'type', render: function(data) { return typeChip(data); } },
                { data: 'elective_group_name', name: 'elective_group_name', defaultContent: '-' },
                { data: 'available_for', name: 'available_for', orderable: false, searchable: false },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[0, 'asc']],
            language: { searchPlaceholder: 'Search @terms('subject')…' }
        });
    });
</script>
@stop
