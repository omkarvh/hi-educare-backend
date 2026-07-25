@extends('adminlte::page')

@section('title', 'Concession List (Head-wise)')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Concession List (Head-wise)</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.finance.concession-report') }}" method="GET" class="d-flex align-items-center">
                <input type="hidden" name="filter" value="1">
                
                <div class="form-group mb-0 mr-3" style="min-width: 250px;">
                    <label class="sr-only">Date Range</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                        </div>
                        <input type="text" name="date_range" class="form-control float-right" id="reservation" value="{{ request('date_range') }}" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary px-4 mr-2">
                    <i class="fas fa-search mr-1"></i> Generate
                </button>
                <a href="{{ route('school.reports.finance.concession-report') }}" class="btn btn-default px-4 border">
                    <i class="fas fa-undo mr-1"></i> Reset
                </a>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <div class="row">
            <div class="col-md-4">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-gift"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Concessions Granted</span>
                        <span class="info-box-number">{{ count($reportData['concessions']) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-hand-holding-usd"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Concession Value</span>
                        <span class="info-box-number">{{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_concession'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-list mr-1"></i> Concession Details
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.finance.export-concession-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Student Details</th>
                                <th>@term('class') (Sec)</th>
                                <th>Fee Head</th>
                                <th class="text-right">Original Amt</th>
                                <th class="text-right">Concession</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['concessions'] as $item)
                                @php 
                                    $student = $item->feeDeposit->studentFee->student ?? null;
                                    $feeType = $item->studentFeeItem->feeType ?? null;
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $item->feeDeposit->payment_date->format('d M Y') }}</td>
                                    <td>
                                        @if($student)
                                            <strong>{{ $student->first_name }} {{ $student->last_name }}</strong>
                                            <div class="text-muted small">Adm: {{ $student->admission_no }}</div>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>
                                        {{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }} 
                                        ({{ $student->sessions->first()?->section?->name ?? 'N/A' }})
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ $feeType->name ?? 'N/A' }}</span>
                                    </td>
                                    <td class="text-right">{{ number_format($item->studentFeeItem->amount ?? 0, 2) }}</td>
                                    <td class="text-right text-success font-weight-bold">
                                        -{{ number_format($item->discount_amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">No concessions found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData['concessions']) > 0)
                            <tfoot>
                                <tr>
                                    <th colspan="6" class="text-right">Total Concession:</th>
                                    <th class="text-right text-success" style="font-size: 1.1rem;">
                                        {{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_concession'], 2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        $(function () {
            $('#reservation').daterangepicker({
                locale: {
                    format: 'MM/DD/YYYY'
                }
            });
        });
    </script>
@stop
