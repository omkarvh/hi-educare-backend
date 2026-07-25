@extends('adminlte::page')

@section('title', 'New Purchase Order')

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'purchase-orders'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3">
    <h4 class="mb-0">New Purchase Order</h4>
    <small class="text-muted">Raise an order against a supplier; goods are received against it later</small>
</div>

<form action="{{ route('school.inventory.purchase-orders.store') }}" method="POST">
    @csrf
    @include('school.inventory.purchase-orders._form', ['order' => null])
</form>
@stop

@section('js')
<script>
const PO_ITEMS = @json($items);
const EXISTING_LINES = @json(old('items', []));
</script>
@include('school.inventory.purchase-orders._form_js')
@stop
