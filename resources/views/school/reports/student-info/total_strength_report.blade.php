@extends('adminlte::page')

@section('title', 'Total Strength Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Total @term('class')-wise Strength Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Generate Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.student-info.total-strength-report') }}" method="GET" class="d-flex align-items-center">
                <input type="hidden" name="filter" value="1">
                <button type="submit" class="btn btn-primary px-4 mr-2">
                    <i class="fas fa-sync-alt mr-1"></i> Load Current Strength
                </button>
                <span class="text-muted small">Generates a live snapshot of all active students across all classes.</span>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-chart-bar mr-1"></i> Strength Analysis
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.student-info.export-total-strength-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0 text-center">
                        <thead style="background-color: #f8f9fa;">
                            <tr>
                                <th rowspan="2" class="align-middle text-left" style="width: 250px;">@term('class') (@term('section'))</th>
                                <th colspan="3" class="bg-info text-white border-bottom-0">Gender Distribution</th>
                                @if(count($reportData['categories']) > 0)
                                    <th colspan="{{ count($reportData['categories']) }}" class="bg-secondary text-white border-bottom-0">Category Distribution</th>
                                @endif
                                @if(count($reportData['religions']) > 0)
                                    <th colspan="{{ count($reportData['religions']) }}" class="bg-navy text-white border-bottom-0">Religion Distribution</th>
                                @endif
                            </tr>
                            <tr style="background-color: #f8f9fa;">
                                <th class="text-primary"><i class="fas fa-mars mr-1"></i> Boys</th>
                                <th class="text-pink"><i class="fas fa-venus mr-1"></i> Girls</th>
                                <th class="bg-light text-dark font-weight-bold">Total</th>
                                @foreach($reportData['categories'] as $cat)
                                    <th class="text-muted small">{{ $cat->name }}</th>
                                @endforeach
                                @foreach($reportData['religions'] as $rel)
                                    <th class="text-muted small">{{ $rel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['strength'] as $row)
                                <tr>
                                    <td class="text-left font-weight-bold text-dark">
                                        {{ $row['class_name'] }} <span class="text-muted font-weight-normal">({{ $row['section_name'] }})</span>
                                    </td>
                                    <td>{{ $row['boys'] }}</td>
                                    <td>{{ $row['girls'] }}</td>
                                    <td class="font-weight-bold bg-light">{{ $row['total'] }}</td>
                                    @foreach($reportData['categories'] as $cat)
                                        <td>{{ $row['categories'][$cat->id] }}</td>
                                    @endforeach
                                    @foreach($reportData['religions'] as $rel)
                                        <td>{{ $row['religions'][$rel] }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + count($reportData['categories']) + count($reportData['religions']) }}" class="text-center py-5 text-muted">
                                        <i class="fas fa-users fa-3x mb-3 d-block text-light"></i>
                                        No active students found in the current session.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData['strength']) > 0)
                            <tfoot class="bg-dark text-white font-weight-bold">
                                <tr>
                                    <td class="text-right text-uppercase">Grand Total</td>
                                    <td>{{ $reportData['grandTotals']['boys'] }}</td>
                                    <td>{{ $reportData['grandTotals']['girls'] }}</td>
                                    <td class="bg-secondary text-white h5 mb-0 align-middle">{{ $reportData['grandTotals']['total'] }}</td>
                                    @foreach($reportData['categories'] as $cat)
                                        <td>{{ $reportData['grandTotals']['categories'][$cat->id] }}</td>
                                    @endforeach
                                    @foreach($reportData['religions'] as $rel)
                                        <td>{{ $reportData['grandTotals']['religions'][$rel] }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif
@stop
