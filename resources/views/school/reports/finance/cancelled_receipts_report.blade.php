@extends('adminlte::page')

@section('title', 'Cancelled Receipts Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Cancelled Receipts Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.finance.cancelled-receipts-report') }}" method="GET" class="d-flex align-items-center">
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
                <a href="{{ route('school.reports.finance.cancelled-receipts-report') }}" class="btn btn-default px-4 border">
                    <i class="fas fa-undo mr-1"></i> Reset
                </a>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <!-- Summary Widgets -->
        <div class="row">
            <div class="col-12 col-md-4">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Cancelled Receipts</span>
                        <span class="info-box-number">{{ count($reportData['receipts']) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-rupee-sign"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Value of Cancellations</span>
                        <span class="info-box-number">{{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_amount'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-list mr-1"></i> Cancelled Receipts Details
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.finance.export-cancelled-receipts-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-striped">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Receipt No</th>
                                <th>Cancelled On</th>
                                <th>Student Details</th>
                                <th>@term('class') (Sec)</th>
                                <th>Payment Mode</th>
                                <th>Amount</th>
                                <th>Cancelled By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['receipts'] as $receipt)
                                @php $student = $receipt->studentFee->student ?? null; @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $receipt->receipt_no }}</strong></td>
                                    <td>{{ $receipt->deleted_at->format('d M Y, h:i A') }}</td>
                                    <td>
                                        @if($student)
                                            <div><strong>{{ $student->first_name }} {{ $student->last_name }}</strong></div>
                                            <div class="text-muted small">Adm: {{ $student->admission_no }}</div>
                                        @else
                                            <span class="text-muted">Unknown Student</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($student)
                                            {{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }} 
                                            ({{ $student->sessions->first()?->section?->name ?? 'N/A' }})
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary">{{ ucfirst($receipt->payment_mode) }}</span>
                                    </td>
                                    <td class="text-danger font-weight-bold">
                                        {{ auth()->user()->school->currency_symbol }}{{ number_format($receipt->amount, 2) }}
                                    </td>
                                    <td>
                                        <span class="badge badge-outline-dark">
                                            <i class="fas fa-user-shield mr-1"></i>
                                            {{ $receipt->audits->first()?->user?->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-receipt fa-3x mb-3 d-block text-light"></i>
                                        No cancelled receipts found in this date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData['receipts']) > 0)
                            <tfoot>
                                <tr>
                                    <th colspan="6" class="text-right">Total Cancelled Amount:</th>
                                    <th class="text-danger" style="font-size: 1.1rem;">{{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['total_amount'], 2) }}</th>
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
