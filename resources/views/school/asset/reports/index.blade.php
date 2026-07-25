@extends('adminlte::page')

@section('title', 'Asset Reports')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'reports'])

<div class="row">
    @foreach($reports as $r)
        <div class="col-lg-4 col-md-6">
            <div class="card card-outline card-indigo">
                <div class="card-body">
                    <h5 class="mb-1"><i class="{{ $r['icon'] }} mr-2 text-indigo"></i>{{ $r['title'] }}</h5>
                    <p class="text-muted small">{{ $r['desc'] }}</p>
                    <div class="btn-group btn-group-sm w-100">
                        <a href="{{ route('school.assets.reports.show', $r['key']) }}" class="btn btn-outline-secondary"><i class="fas fa-table mr-1"></i> View</a>
                        <a href="{{ route('school.assets.reports.pdf', $r['key']) }}" class="btn btn-outline-danger"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
                        <a href="{{ route('school.assets.reports.excel', $r['key']) }}" class="btn btn-outline-success"><i class="fas fa-file-csv mr-1"></i> CSV</a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@stop
