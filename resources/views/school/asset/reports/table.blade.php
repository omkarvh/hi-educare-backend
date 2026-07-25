@extends('adminlte::page')

@section('title', $title)

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'reports'])

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h3 class="card-title mb-0">{{ $title }} <span class="badge badge-light ml-1">{{ count($rows) }}</span></h3>
        <div>
            <a href="{{ route('school.assets.reports.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Reports</a>
            <a href="{{ route('school.assets.reports.pdf', $key) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
            <a href="{{ route('school.assets.reports.excel', $key) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-file-csv mr-1"></i> CSV</a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-sm table-striped table-hover">
            <thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-4">No data for this report.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
