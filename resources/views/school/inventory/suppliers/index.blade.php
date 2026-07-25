@extends('adminlte::page')
@section('title', 'Suppliers')
@section('plugins.Datatables', true)
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'suppliers'])
@include('school.partials._alerts')

@php
    $taxIdName = auth()->user()->school->inventory_tax_id_name ?? 'GSTIN';
    // Chip tone per supplier type.
    $typeTones = [
        'general'        => 'is-muted',
        'book_vendor'    => 'is-indigo',
        'uniform_vendor' => 'is-violet',
        'medical'        => 'is-blue',
        'other'          => 'is-muted',
    ];
@endphp

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('school.inventory.suppliers.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add Supplier
    </a>
</div>

<table class="table tpl-table" id="suppliers-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Type</th>
            <th>Contact</th>
            <th>Phone</th>
            <th>{{ $taxIdName }}</th>
            <th>Status</th>
            <th class="text-right" style="width:110px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($suppliers as $supplier)
        @php $type = $supplier->supplier_type ?? 'general'; @endphp
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="sup-name">{{ $supplier->name }}</td>
            <td>
                <span class="tpl-chip {{ $typeTones[$type] ?? 'is-muted' }}">
                    {{ ucwords(str_replace('_', ' ', $type)) }}
                </span>
            </td>
            <td>{{ $supplier->contact_person ?: '—' }}</td>
            <td class="text-nowrap">
                @if($supplier->phone)
                    <a href="tel:{{ $supplier->phone }}" class="sup-phone">{{ $supplier->phone }}</a>
                @else
                    <span class="text-muted">—</span>
                @endif
            </td>
            <td class="sup-taxid">{{ $supplier->gstin ?: '—' }}</td>
            <td>
                <span class="tpl-chip {{ ($supplier->is_active ?? true) ? 'is-green' : 'is-muted' }}">
                    {{ ($supplier->is_active ?? true) ? 'Active' : 'Inactive' }}
                </span>
            </td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.inventory.suppliers.edit', $supplier) }}" class="tpl-icon-btn" title="Edit supplier">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.inventory.suppliers.destroy', $supplier) }}" method="POST" class="d-inline m-0"
                      onsubmit="return confirm('Delete this supplier?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete supplier">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($suppliers->isEmpty())
    <div class="tpl-card no-hover mt-3">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-truck"></i></div>
            <div class="tpl-empty-title">No suppliers yet</div>
            <div class="tpl-empty-sub mb-3">Add the vendors you buy stock from, then raise purchase orders against them.</div>
            <a href="{{ route('school.inventory.suppliers.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add Supplier
            </a>
        </div>
    </div>
@endif
@stop

@section('css')
<style>
    .sup-name { font-weight: 600; color: var(--tpl-text); }
    .sup-phone { color: var(--tpl-text-2); }
    .sup-phone:hover { color: var(--tpl-primary); }
    .sup-taxid { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: var(--tpl-text-3); }
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    tplDataTable('#suppliers-table', {
        tplTitle: '<i class="fas fa-truck"></i> All Suppliers',
        tplView: { key: 'school-inventory-suppliers' },
        columnDefs: [
            { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        language: { searchPlaceholder: 'Search suppliers…' }
    });
});
</script>
@endpush
