@extends('adminlte::page')

@section('title', 'Manage Hostels')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content')
@include('school.hostel.partials.header', ['activeTab' => 'hostels'])
@include('school.partials._alerts')

@php
    // Chip tone per hostel type.
    $typeTones = ['boys' => 'is-blue', 'girls' => 'is-violet', 'combined' => 'is-indigo'];
@endphp

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.hostel.hostels.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Hostel
    </a>
</div>

<table id="hostels-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Hostel Name</th>
            <th>Type</th>
            <th class="text-center">Rooms</th>
            <th>Address</th>
            <th class="text-right" style="width: 110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($hostels as $hostel)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="hs-name">{{ $hostel->name }}</td>
            <td>
                <span class="tpl-chip {{ $typeTones[$hostel->type] ?? 'is-muted' }}">{{ ucfirst($hostel->type) }}</span>
            </td>
            <td class="text-center">{{ $hostel->rooms_count }}</td>
            <td>{{ $hostel->address ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.hostel.hostels.edit', $hostel) }}" class="tpl-icon-btn" title="Edit hostel">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.hostel.hostels.destroy', $hostel) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Are you sure you want to delete this hostel?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete hostel">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($hostels->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-building"></i></div>
            <div class="tpl-empty-title">No hostels yet</div>
            <div class="tpl-empty-sub mb-3">Create a hostel first, then add rooms and allocate students to it.</div>
            <a href="{{ route('school.hostel.hostels.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add New Hostel
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .hs-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#hostels-table', {
        tplTitle: '<i class="fas fa-building"></i> All Hostels',
        tplView: { key: 'school-hostel-hostels' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search hostels…' }
    });
});
</script>
@stop
