@extends('apps.financial_analytics.layout')

@section('fa_content')
<div class="row mb-3">
    <div class="col-md-12">
        <form method="GET" action="{{ route('school.apps.fa.profit-loss') }}" class="form-inline bg-white p-3 rounded shadow-sm border">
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
            <a href="{{ route('school.apps.fa.profit-loss') }}" class="btn btn-default ml-2">Reset to Current Month</a>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h3 class="card-title m-0"><i class="fas fa-file-invoice-dollar mr-2"></i> Detailed Profit & Loss Statement</h3>
                <span class="badge badge-light">Period: {{ \Carbon\Carbon::parse($startDate)->format('d M, Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M, Y') }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered m-0">
                        <thead class="bg-light">
                            <tr>
                                <th>Account Classification</th>
                                <th class="text-right" style="width: 200px;">Amount ({{ auth()->user()->school->currency_symbol ?? '$' }})</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- REVENUES -->
                            <tr class="bg-success text-white">
                                <td colspan="2" class="font-weight-bold"><i class="fas fa-arrow-up mr-2"></i> OPERATING REVENUE</td>
                            </tr>
                            
                            <!-- Fee Collections -->
                            <tr class="bg-light">
                                <td colspan="2" class="font-weight-bold pl-4 text-success">Fee Collections</td>
                            </tr>
                            @forelse($feesGrouped as $group => $amount)
                            <tr>
                                <td class="pl-5 text-muted"><i class="fas fa-angle-right mr-2"></i>{{ $group }}</td>
                                <td class="text-right">{{ number_format($amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted">No fee collections in this period.</td></tr>
                            @endforelse
                            <tr class="bg-light">
                                <td class="font-weight-bold text-right">Total Fees</td>
                                <td class="text-right font-weight-bold text-success">{{ number_format($totalFees, 2) }}</td>
                            </tr>

                            <!-- Other Incomes -->
                            <tr class="bg-light">
                                <td colspan="2" class="font-weight-bold pl-4 text-success">Other Income</td>
                            </tr>
                            @forelse($incomesGrouped as $head => $amount)
                            <tr>
                                <td class="pl-5 text-muted"><i class="fas fa-angle-right mr-2"></i>{{ $head }}</td>
                                <td class="text-right">{{ number_format($amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted">No other incomes in this period.</td></tr>
                            @endforelse
                            <tr class="bg-light">
                                <td class="font-weight-bold text-right">Total Other Income</td>
                                <td class="text-right font-weight-bold text-success">{{ number_format($totalIncomes, 2) }}</td>
                            </tr>

                            <!-- Total Revenue -->
                            <tr style="background-color: #d4edda;">
                                <td class="font-weight-bold text-right h5 m-0 text-success">TOTAL GROSS REVENUE</td>
                                <td class="text-right font-weight-bold h5 m-0 text-success">{{ number_format($totalRevenue, 2) }}</td>
                            </tr>

                            <!-- EXPENSES -->
                            <tr class="bg-danger text-white">
                                <td colspan="2" class="font-weight-bold mt-4"><i class="fas fa-arrow-down mr-2"></i> OPERATING EXPENSES</td>
                            </tr>
                            
                            <!-- General Expenses -->
                            <tr class="bg-light">
                                <td colspan="2" class="font-weight-bold pl-4 text-danger">General Expenses</td>
                            </tr>
                            @forelse($expensesGrouped as $head => $amount)
                            <tr>
                                <td class="pl-5 text-muted"><i class="fas fa-angle-right mr-2"></i>{{ $head }}</td>
                                <td class="text-right">{{ number_format($amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted">No general expenses in this period.</td></tr>
                            @endforelse
                            <tr class="bg-light">
                                <td class="font-weight-bold text-right">Total General Expenses</td>
                                <td class="text-right font-weight-bold text-danger">{{ number_format($totalGeneralExpenses, 2) }}</td>
                            </tr>

                            <!-- Payroll -->
                            <tr class="bg-light">
                                <td colspan="2" class="font-weight-bold pl-4 text-danger">Payroll & Salaries</td>
                            </tr>
                            <tr>
                                <td class="pl-5 text-muted"><i class="fas fa-angle-right mr-2"></i>Staff Payroll Disbursed</td>
                                <td class="text-right">{{ number_format($totalPayroll, 2) }}</td>
                            </tr>
                            <tr class="bg-light">
                                <td class="font-weight-bold text-right">Total Payroll</td>
                                <td class="text-right font-weight-bold text-danger">{{ number_format($totalPayroll, 2) }}</td>
                            </tr>

                            <!-- Total Costs -->
                            <tr style="background-color: #f8d7da;">
                                <td class="font-weight-bold text-right h5 m-0 text-danger">TOTAL OPERATING EXPENSES</td>
                                <td class="text-right font-weight-bold h5 m-0 text-danger">{{ number_format($totalCost, 2) }}</td>
                            </tr>

                            <!-- NET INCOME -->
                            <tr class="{{ $netProfit >= 0 ? 'bg-success' : 'bg-danger' }} text-white">
                                <td class="font-weight-bold text-right h4 m-0">NET PROFIT / (LOSS)</td>
                                <td class="text-right font-weight-bold h4 m-0">{{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($netProfit, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
