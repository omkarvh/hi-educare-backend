@extends('adminlte::page')
@section('title', 'Edit Supplier')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'suppliers'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3">
    <h4 class="mb-0">Edit Supplier</h4>
    <small class="text-muted">{{ $supplier->name }}</small>
</div>

<div class="row">
    <div class="col-lg-9">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-truck"></i> Supplier Details</h5>
                <span class="tpl-chip {{ ($supplier->is_active ?? true) ? 'is-green' : 'is-muted' }}">
                    {{ ($supplier->is_active ?? true) ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <form action="{{ route('school.inventory.suppliers.update', $supplier) }}" method="POST">
                @method('PUT')
                @include('school.inventory.suppliers._form', ['buttonText' => 'Update Supplier'])
            </form>
        </div>
    </div>
</div>
@stop
