@extends('adminlte::page')

@section('title', 'Parents & Guardians')

@section('plugins.Datatables', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-start justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-1">Parents &amp; Guardians</h3>
        <small class="text-muted">Every parent account in your school, with the children linked to each one.</small>
    </div>
    <div class="d-flex align-items-center mt-2 mt-md-0" style="gap:10px;">
        <span class="tpl-chip is-blue">{{ $parentCount }} Parent {{ \Illuminate\Support\Str::plural('Account', $parentCount) }}</span>
        <a href="{{ route('school.parents.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Add Parent
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="card shadow-none border-0 bg-transparent">
    <div class="card-body p-0">
        <table id="parents-table" class="table" style="width:100%">
            <thead>
                <tr>
                    <th>Parent</th>
                    <th>Login / Username</th>
                    <th class="text-center">Children</th>
                    <th class="d-none d-md-table-cell">Added</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    .pm-name-cell { display:flex; align-items:center; gap:10px; min-width:0; }
    .pm-avatar {
        width:36px; height:36px; border-radius:50%; flex:0 0 36px;
        display:flex; align-items:center; justify-content:center;
        background:var(--tpl-primary-soft); color:var(--tpl-primary);
        font-weight:700; font-size:.85rem;
    }
    .pm-avatar-img { object-fit:cover; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,.12); }
    .pm-name-wrap { min-width:0; display:flex; flex-direction:column; }
    .pm-name { font-weight:600; color:var(--tpl-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pm-sub { display:flex; flex-wrap:wrap; gap:10px; margin-top:2px; }
    .pm-sub-item { font-size:.76rem; color:var(--tpl-text-3); white-space:nowrap; }
    .pm-sub-item i { opacity:.7; margin-right:3px; }
    .pm-sub-muted { font-style:italic; }
</style>
@stop

@section('js')
<script>
$(document).ready(function () {
    tplDataTable('#parents-table', {
        tplTitle: '<i class="fas fa-user-friends"></i> Parent Accounts',
        tplView: { key: 'school-parents' },
        processing: true,
        serverSide: true,
        ajax: "{{ route('school.parents.index') }}",
        columns: [
            { data: 'name_display', name: 'name' },
            { data: 'username', name: 'email' },
            { data: 'children_display', name: 'children_count', className: 'text-center', orderable: false, searchable: false },
            { data: 'created', name: 'created_at', className: 'd-none d-md-table-cell' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        order: [[0, 'asc']],
        language: { searchPlaceholder: 'Search by name or username…' }
    });
});
</script>
@stop
