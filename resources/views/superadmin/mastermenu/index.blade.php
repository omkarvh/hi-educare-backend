@extends('adminlte::page')

@section('title', 'Master Menu Builder')

@section('plugins.Sweetalert2', true)
@section('plugins.Nestable2', true)
@section('plugins.JqueryUI', true)

@section('content_header')
    <h1>Master Menu Builder</h1>
@stop

@section('content')
<div class="card card-primary card-tabs">
    <div class="card-header p-0 pt-1">
        <ul class="nav nav-tabs" id="menu-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="structure-tab-link" data-toggle="pill" href="#structure-tab" role="tab">Menu Structure & Visibility</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="order-tab-link" data-toggle="pill" href="#order-tab" role="tab">Role-Specific Order</a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content" id="menu-tabs-content">
            {{-- TAB 1: STRUCTURE --}}
            <div class="tab-pane fade show active" id="structure-tab" role="tabpanel">
                @include('superadmin.mastermenu._structure_tab')
            </div>
            {{-- TAB 2: ROLE ORDER --}}
            <div class="tab-pane fade" id="order-tab" role="tabpanel">
                @include('superadmin.mastermenu._order_tab')
            </div>
        </div>
    </div>
</div>

{{-- MODALS --}}
@include('superadmin.mastermenu._modals', ['roleNames' => $roleNames])

@stop