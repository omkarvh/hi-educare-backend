@extends('adminlte::page')

@section('title', 'Data Explorer - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-table text-success"></i> Data Explorer: {{ $school->name }}</h1>
    <div>
        <a href="{{ route('superadmin.schools.explorer.graph', $school->id) }}" class="btn btn-success"><i class="fas fa-project-diagram"></i> Relationship Graph</a>
        <a href="{{ route('superadmin.schools.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Schools</a>
    </div>
</div>
@stop

@section('content')
@include('superadmin.schools.explorer._styles')
<div class="dx-explorer">
@include('superadmin.schools.explorer._editbar')
<div class="callout callout-info py-2 mb-2">
    <i class="fas fa-info-circle"></i> Read-only view scoped to <strong>{{ $school->name }}</strong> (ID: {{ $school->id }}).
    Only this school's tenant &amp; dependent tables are shown.
</div>

<div class="row">
    <div class="col-md-3 col-6">
        <div class="info-box bg-info mb-3">
            <span class="info-box-icon"><i class="fas fa-database"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total rows (scoped)</span>
                <span class="info-box-number">{{ number_format($summary['total_rows']) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="info-box bg-success mb-3">
            <span class="info-box-icon"><i class="fas fa-table"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Tables with data</span>
                <span class="info-box-number">{{ $summary['tables_with_data'] }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="info-box bg-secondary mb-3">
            <span class="info-box-icon"><i class="fas fa-school"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Tenant tables</span>
                <span class="info-box-number">{{ $summary['tenant_total'] }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="info-box bg-warning mb-3">
            <span class="info-box-icon"><i class="fas fa-project-diagram"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Dependent tables</span>
                <span class="info-box-number">{{ $summary['dependent_total'] }}</span>
            </div>
        </div>
    </div>
</div>

<div class="card card-success card-outline">
    <div class="card-header dx-toolbar py-2">
        <h3 class="card-title mt-1">Tables with data</h3>
        <input type="text" id="tableSearch" class="form-control form-control-sm" style="max-width:260px;"
               placeholder="Filter {{ count($tables) }} tables…" onkeyup="filterTables()">
    </div>
    <div class="dx-scroll">
        <table class="table table-bordered dx-table" id="tablesList">
            <thead>
                <tr>
                    <th style="width:40px;" class="text-center">#</th>
                    <th style="width:30px;"></th>
                    <th>Table</th>
                    <th style="width:110px;">Type</th>
                    <th class="dx-num" style="width:110px;">Rows</th>
                    <th style="width:90px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tables as $t)
                @php $url = route('superadmin.schools.explorer.table', [$school->id, $t['table']]); @endphp
                <tr style="cursor:pointer;" onclick="window.location='{{ $url }}'">
                    <td class="text-center text-muted">{{ $loop->iteration }}</td>
                    <td class="text-center"><span class="dx-dot {{ $t['category'] }}"></span></td>
                    <td><strong>{{ $t['table'] }}</strong></td>
                    <td>
                        @if($t['category'] === \App\Services\Tenancy\SchoolDataMap::CATEGORY_TENANT)
                            <span class="badge badge-secondary">tenant</span>
                        @else
                            <span class="badge badge-warning">dependent</span>
                        @endif
                    </td>
                    <td class="dx-num">{{ number_format($t['rows']) }}</td>
                    <td class="text-right"><a href="{{ $url }}" class="btn btn-xs btn-outline-success"><i class="fas fa-eye"></i> Browse</a></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">No scoped data found for this school.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
@stop

@section('js')
<script>
function filterTables() {
    var q = document.getElementById('tableSearch').value.toLowerCase();
    document.querySelectorAll('#tablesList tbody tr').forEach(function (row) {
        var name = row.querySelector('td');
        if (!name) return;
        row.style.display = name.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
}
</script>
@stop
