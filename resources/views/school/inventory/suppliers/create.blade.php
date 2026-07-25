@extends('adminlte::page')
@section('title', 'Add New Supplier')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'suppliers'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3">
    <h4 class="mb-0">Add New Supplier</h4>
    <small class="text-muted">Vendors you raise purchase orders and record payments against</small>
</div>

<div class="row">
    <div class="col-lg-9">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-truck"></i> Supplier Details</h5>
            </div>
            <form action="{{ route('school.inventory.suppliers.store') }}" method="POST">
                @include('school.inventory.suppliers._form', ['buttonText' => 'Create Supplier'])
            </form>
        </div>
    </div>
</div>
@stop
