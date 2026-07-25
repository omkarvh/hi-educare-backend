@extends('adminlte::page')

@section('title', 'Add Inventory Item')

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'items'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3">
    <h4 class="mb-0">Add Item</h4>
    <small class="text-muted">Register a stock item with its unit, pricing and reorder level</small>
</div>

<form action="{{ route('school.inventory.items.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('school.inventory.items._form', ['item' => null])
</form>
@stop

@section('js')
<script>
$(function () {
    function toggleUnitOther() {
        $('#unit-other-wrap').toggle($('#unit-select').val() === '__other__');
    }
    $('#unit-select').on('change', toggleUnitOther);
    toggleUnitOther();
});
</script>
@stop
