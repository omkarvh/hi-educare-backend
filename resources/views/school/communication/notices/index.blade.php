@extends('adminlte::page')

@section('title', 'Notice Board')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Notice Board</h3>
    <small class="text-muted">Announcements published to parents, staff and classes</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end mb-3" style="gap:8px;">
    @if($showAll)
        <a href="{{ route('school.notices.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-filter mr-1"></i> This session only
        </a>
    @else
        <a href="{{ route('school.notices.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-layer-group mr-1"></i> View all sessions
        </a>
    @endif
    <a href="{{ route('school.notices.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Notice
    </a>
</div>

<table id="notices-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Title</th>
            <th>Sent To</th>
            <th>Published On</th>
            <th>Social</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
@stop

@section('css')
<style>
    .notice-title { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#notices-table', {
            tplTitle: '<i class="fas fa-bullhorn"></i> {{ $showAll ? 'Notices — all sessions' : 'Notices — this session' }}',
            tplView: {
                key: 'school-notices',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.title || '') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Sent To</span><div class="tpl-gc-value">' + (d.sent_to || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Published</span><div class="tpl-gc-value">' + (d.published_at || '-') + '</div></div>' +
                        (d.social ? '<div class="tpl-gc-field"><span class="tpl-gc-label">Social</span><div class="tpl-gc-value">' + d.social + '</div></div>' : '') +
                        '<div class="tpl-gc-actions">' + (d.actions || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.notices.data', $showAll ? ['session' => 'all'] : []) }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'tpl-td-num' },
                { data: 'title', name: 'title', className: 'notice-title' },
                { data: 'sent_to', name: 'recipient_type' },
                { data: 'published_at', name: 'published_at', className: 'text-nowrap' },
                { data: 'social', name: 'social', orderable: false, searchable: false },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right text-nowrap' }
            ],
            order: [[3, 'desc']],
            language: { searchPlaceholder: 'Search notices…' }
        });
    });
</script>
@stop
