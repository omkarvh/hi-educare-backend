@extends('adminlte::page')

@section('title', 'Financial Analytics')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 text-dark">
            <i class="fas fa-chart-pie text-primary mr-2"></i> Financial Analytics
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Financial Analytics</li>
        </ol>
    </div>
@stop

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-2 bg-white rounded">
                <ul class="nav nav-pills nav-fill">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('school.apps.fa.index') ? 'active bg-primary' : 'text-dark' }}" href="{{ route('school.apps.fa.index') }}">
                            <i class="fas fa-tachometer-alt mr-1"></i> Executive Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('school.apps.fa.profit-loss') ? 'active bg-primary' : 'text-dark' }}" href="{{ route('school.apps.fa.profit-loss') }}">
                            <i class="fas fa-file-invoice-dollar mr-1"></i> Profit & Loss
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('school.apps.fa.cash-flow') ? 'active bg-primary' : 'text-dark' }}" href="{{ route('school.apps.fa.cash-flow') }}">
                            <i class="fas fa-water mr-1"></i> Cash Flow
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('school.apps.fa.trial-balance') ? 'active bg-primary' : 'text-dark' }}" href="{{ route('school.apps.fa.trial-balance') }}">
                            <i class="fas fa-balance-scale mr-1"></i> Trial Balance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('school.apps.fa.export.index') ? 'active bg-primary' : 'text-dark' }}" href="{{ route('school.apps.fa.export.index') }}">
                            <i class="fas fa-file-export mr-1"></i> Tally Export Hub
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

@yield('fa_content')

@stop

@push('css')
<style>
    .nav-pills .nav-link { border-radius: 8px; font-weight: 500; }
    .nav-pills .nav-link:hover { background-color: #f8f9fa; }
    .nav-pills .nav-link.active:hover { background-color: #0069d9; }
</style>
@endpush
