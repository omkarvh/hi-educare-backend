@extends('adminlte::page')

@section('title', terms('class'))

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'classes'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap: 8px;">
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#reorder-classes-modal">
        <i class="fas fa-sort mr-1"></i> Reorder
    </button>
    <a href="{{ route('school.classes.bulk.create') }}" class="btn tpl-btn-ghost"><i class="fas fa-upload mr-1"></i> Bulk Import</a>
    <a href="{{ route('school.classes.bulk.export') }}" class="btn tpl-btn-ghost"><i class="fas fa-download mr-1"></i> Export CSV</a>
</div>

<table id="classes-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th style="width: 50px;">ID</th>
            <th>Name</th>
            <th>Coordinator</th>
            <th>Students Enrolled</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

{{-- Reorder modal. Kept out of the DataTable because the table is server-side
     paginated and drag-ordering a paginated table is meaningless — this shows
     every class at once, which is also how the school thinks about the list. --}}
<div class="modal fade" id="reorder-classes-modal" tabindex="-1" role="dialog" aria-labelledby="reorder-classes-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header tpl-modal-head">
                <h5 class="modal-title" id="reorder-classes-title">Reorder @terms('class')</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">
                    Drag to set the order classes appear in throughout the app. Until you save an order here,
                    classes are sorted automatically by name.
                </p>
                <ul class="list-group" id="reorder-classes-list">
                    @foreach($orderedClasses as $orderedClass)
                    <li class="list-group-item d-flex align-items-center reorder-class-item" data-id="{{ $orderedClass->id }}" style="cursor: grab;">
                        <i class="fas fa-grip-vertical text-muted mr-3"></i>
                        <span>{{ $orderedClass->name }}</span>
                    </li>
                    @endforeach
                </ul>
                @if($orderedClasses->isEmpty())
                <p class="text-muted mb-0">No classes to reorder yet.</p>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn tpl-btn-primary" id="save-class-order" @disabled($orderedClasses->isEmpty())>Save Order</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .tpl-modal-head { background: var(--tpl-grad); color: #fff; border-bottom: 0; }
    .tpl-modal-head .modal-title { font-weight: 600; }
    .tpl-modal-head .close { color: #fff; opacity: .9; text-shadow: none; }
    #reorder-classes-list .list-group-item { border-color: var(--tpl-border); }
</style>
@stop

@section('js')
{{-- SortableJS, served from the local cdn cache like the gallery reorder does. --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-Sortable.min.js') }}"></script>
<script>
    $(document).ready(function() {
        tplDataTable('#classes-table', {
            tplTitle: '<i class="fas fa-chalkboard"></i> All @terms('class')',
            tplView: {
                key: 'school-classes',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.name || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Coordinator</span><div class="tpl-gc-value">' + (d.coordinator || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Students Enrolled</span><div class="tpl-gc-value">' + (d.students_count || 0) + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.classes.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'coordinator', name: 'coordinator' },
                {
                    data: 'students_count',
                    name: 'students_count',
                    searchable: false,
                    render: function(data, type, row) { return data ? data : 0; }
                },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            // Deliberately empty: sending no order param lets the server's
            // orderedByLevel() (explicit sort_order, else the name heuristic)
            // decide the order, so this list matches every other class list in
            // the app. Clicking a column header still sorts as usual.
            order: [],
            language: { searchPlaceholder: 'Search @terms('class')…' }
        });

        // ---------------------------------------------------------------
        // Reorder classes (SortableJS -> POST -> reload the table)
        // ---------------------------------------------------------------
        var reorderList = document.getElementById('reorder-classes-list');
        if (reorderList) {
            Sortable.create(reorderList, {
                animation: 150,
                ghostClass: 'bg-light'
            });
        }

        $('#save-class-order').on('click', function() {
            var $btn = $(this);
            var order = $('#reorder-classes-list .reorder-class-item').map(function() {
                return $(this).data('id');
            }).get();

            if (!order.length) {
                return;
            }

            $btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ route('school.classes.reorder') }}",
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    order: order
                },
                success: function(res) {
                    $('#reorder-classes-modal').modal('hide');
                    $('#classes-table').DataTable().ajax.reload(null, false);
                    if (window.toastr) {
                        toastr.success(res.message || '@term('class') order saved.');
                    }
                },
                error: function(xhr) {
                    // 409 means another admin added or removed a class while this
                    // modal was open, so the posted list no longer covers every
                    // class. Saving a partial order would corrupt the ordering,
                    // so the server refuses and we tell the user to reload.
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save order.';
                    if (window.toastr) {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Save Order');
                }
            });
        });
    });
</script>
@stop
