@extends('apps.financial_analytics.layout')

@section('fa_content')
<div class="row mb-3">
    <div class="col-md-12">
        <form method="GET" action="{{ route('school.apps.fa.cash-flow') }}" class="form-inline bg-white p-3 rounded shadow-sm border">
            <div class="form-group mr-3">
                <label class="mr-2"><i class="fas fa-filter mr-1 text-muted"></i> Date Range:</label>
                <div class="input-group">
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                    <div class="input-group-prepend input-group-append">
                        <span class="input-group-text bg-light border-left-0 border-right-0">to</span>
                    </div>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filter</button>
            <a href="{{ route('school.apps.fa.cash-flow') }}" class="btn btn-default ml-2">Reset to Last 6 Months</a>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-water mr-2"></i> Monthly Cash Flow Statement</h3>
                <span class="badge badge-light">Period: {{ \Carbon\Carbon::parse($startDate)->format('M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('M Y') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered m-0 text-center">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-left" style="width: 250px;">Cash Flow Item</th>
                                @foreach($periods as $month => $data)
                                    <th>{{ $data['label'] }}</th>
                                @endforeach
                                <th class="bg-info text-white">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- INFLOWS -->
                            <tr class="bg-success text-white">
                                <td colspan="{{ count($periods) + 2 }}" class="text-left font-weight-bold"><i class="fas fa-plus-circle mr-2"></i> CASH INFLOWS</td>
                            </tr>
                            <tr>
                                <td class="text-left pl-4">Fee Collections</td>
                                @php $totalFeesRow = 0; @endphp
                                @foreach($periods as $month => $data)
                                    @php $totalFeesRow += $data['inflows']['fees']; @endphp
                                    <td>{{ number_format($data['inflows']['fees'], 2) }}</td>
                                @endforeach
                                <td class="font-weight-bold bg-light">{{ number_format($totalFeesRow, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-left pl-4">Other Incomes</td>
                                @php $totalOtherRow = 0; @endphp
                                @foreach($periods as $month => $data)
                                    @php $totalOtherRow += $data['inflows']['other']; @endphp
                                    <td>{{ number_format($data['inflows']['other'], 2) }}</td>
                                @endforeach
                                <td class="font-weight-bold bg-light">{{ number_format($totalOtherRow, 2) }}</td>
                            </tr>
                            <tr class="bg-light font-weight-bold text-success">
                                <td class="text-right">Total Cash In</td>
                                @foreach($periods as $month => $data)
                                    <td>{{ number_format($data['total_inflows'], 2) }}</td>
                                @endforeach
                                <td>{{ number_format($grandTotalInflows, 2) }}</td>
                            </tr>

                            <!-- OUTFLOWS -->
                            <tr class="bg-danger text-white">
                                <td colspan="{{ count($periods) + 2 }}" class="text-left font-weight-bold mt-3"><i class="fas fa-minus-circle mr-2"></i> CASH OUTFLOWS</td>
                            </tr>
                            <tr>
                                <td class="text-left pl-4">General Expenses</td>
                                @php $totalExpRow = 0; @endphp
                                @foreach($periods as $month => $data)
                                    @php $totalExpRow += $data['outflows']['expenses']; @endphp
                                    <td>{{ number_format($data['outflows']['expenses'], 2) }}</td>
                                @endforeach
                                <td class="font-weight-bold bg-light">{{ number_format($totalExpRow, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-left pl-4">Payroll Disbursed</td>
                                @php $totalPayRow = 0; @endphp
                                @foreach($periods as $month => $data)
                                    @php $totalPayRow += $data['outflows']['payroll']; @endphp
                                    <td>{{ number_format($data['outflows']['payroll'], 2) }}</td>
                                @endforeach
                                <td class="font-weight-bold bg-light">{{ number_format($totalPayRow, 2) }}</td>
                            </tr>
                            <tr class="bg-light font-weight-bold text-danger">
                                <td class="text-right">Total Cash Out</td>
                                @foreach($periods as $month => $data)
                                    <td>{{ number_format($data['total_outflows'], 2) }}</td>
                                @endforeach
                                <td>{{ number_format($grandTotalOutflows, 2) }}</td>
                            </tr>

                            <!-- NET CASH FLOW -->
                            <tr class="bg-dark text-white font-weight-bold h5">
                                <td class="text-right m-0 py-3">NET CASH FLOW</td>
                                @foreach($periods as $month => $data)
                                    <td class="{{ $data['net_cash'] >= 0 ? 'text-success' : 'text-danger' }} py-3">
                                        {{ $data['net_cash'] >= 0 ? '+' : '' }}{{ number_format($data['net_cash'], 2) }}
                                    </td>
                                @endforeach
                                <td class="{{ $grandNetCash >= 0 ? 'text-success' : 'text-danger' }} py-3">
                                    {{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($grandNetCash, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
