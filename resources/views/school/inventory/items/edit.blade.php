@extends('adminlte::page')

@section('title', 'Edit Inventory Item')

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'items'])
@include('school.partials._alerts')

<div class="tpl-page-head mb-3">
    <h4 class="mb-0">Edit Item</h4>
    <small class="text-muted">{{ $item->name }}{{ $item->sku ? ' · ' . $item->sku : '' }}</small>
</div>

<form action="{{ route('school.inventory.items.update', $item) }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')
    @include('school.inventory.items._form', ['item' => $item])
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
