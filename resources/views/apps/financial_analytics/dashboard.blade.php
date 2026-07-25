@extends('apps.financial_analytics.layout')

@section('fa_content')
<div class="row mb-3">
    <div class="col-md-12 text-right">
        <form method="GET" action="{{ route('school.apps.fa.index') }}" class="form-inline d-inline-block">
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                </div>
                <select name="year" class="form-control" onchange="this.form.submit()">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>Year {{ $y }}</option>
                    @endfor
                </select>
            </div>
        </form>
    </div>
</div>

<!-- KPI Widgets -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info shadow-sm">
            <div class="inner">
                <h3>{{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($totalRevenue, 2) }}</h3>
                <p>Total Revenue (YTD)</p>
            </div>
            <div class="icon"><i class="fas fa-arrow-up"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger shadow-sm">
            <div class="inner">
                <h3>{{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($totalCost, 2) }}</h3>
                <p>Total Costs (YTD)</p>
            </div>
            <div class="icon"><i class="fas fa-arrow-down"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box {{ $netProfit >= 0 ? 'bg-success' : 'bg-warning' }} shadow-sm">
            <div class="inner">
                <h3>{{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($netProfit, 2) }}</h3>
                <p>Net Profit / Loss</p>
            </div>
            <div class="icon"><i class="fas fa-coins"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-purple shadow-sm">
            <div class="inner">
                <h3>{{ $profitMargin }}<sup style="font-size: 20px">%</sup></h3>
                <p>Profit Margin</p>
            </div>
            <div class="icon"><i class="fas fa-percentage"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Chart -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header border-0">
                <h3 class="card-title"><i class="fas fa-chart-line mr-1"></i> Revenue vs Costs ({{ $year }})</h3>
            </div>
            <div class="card-body">
                <canvas id="financeChart" style="min-height: 350px; height: 350px; max-height: 350px; max-width: 100%;"></canvas>
            </div>
        </div>
    </div>

    <!-- Profit & Loss Summary -->
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-1"></i> Profit & Loss Summary</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped">
                    <thead class="bg-light">
                        <tr>
                            <th colspan="2">Revenue (Credits)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Fee Collections</td>
                            <td class="text-right text-success">{{ number_format($feeDeposits, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Other Incomes</td>
                            <td class="text-right text-success">{{ number_format($otherIncome, 2) }}</td>
                        </tr>
                        <tr class="font-weight-bold">
                            <td>Total Revenue</td>
                            <td class="text-right text-success">{{ number_format($totalRevenue, 2) }}</td>
                        </tr>
                    </tbody>
                    <thead class="bg-light border-top">
                        <tr>
                            <th colspan="2">Costs & Expenses (Debits)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Payroll / Salaries</td>
                            <td class="text-right text-danger">{{ number_format($totalPayroll, 2) }}</td>
                        </tr>
                        <tr>
                            <td>General Expenses</td>
                            <td class="text-right text-danger">{{ number_format($generalExpenses, 2) }}</td>
                        </tr>
                        <tr class="font-weight-bold">
                            <td>Total Costs</td>
                            <td class="text-right text-danger">{{ number_format($totalCost, 2) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-light border-top">
                        <tr class="font-weight-bold" style="font-size: 1.1rem;">
                            <td>Net Profit (Loss)</td>
                            <td class="text-right {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ auth()->user()->school->currency_symbol ?? '$' }}{{ number_format($netProfit, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>


@stop

@push('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.js') }}"></script>
<script>
    $(function () {
        var ctx = document.getElementById('financeChart').getContext('2d');
        var monthlyRevenue = {!! json_encode(array_values($monthlyRevenue)) !!};
        var monthlyCost = {!! json_encode(array_values($monthlyCost)) !!};
        
        var chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [
                    {
                        label: 'Revenue',
                        backgroundColor: '#17a2b8',
                        data: monthlyRevenue
                    },
                    {
                        label: 'Costs',
                        backgroundColor: '#dc3545',
                        data: monthlyCost
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true
                        }
                    }]
                }
            }
        });
    });
</script>
@endpush
