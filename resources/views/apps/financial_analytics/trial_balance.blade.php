@extends('apps.financial_analytics.layout')

@section('fa_content')
<div class="row mb-3">
    <div class="col-md-12 text-right">
        <form method="GET" action="{{ route('school.apps.fa.trial-balance') }}" class="form-inline d-inline-block">
            <label class="mr-2 font-weight-bold">Financial Year</label>
            <select name="fy" class="form-control" onchange="this.form.submit()">
                @foreach($financialYears as $fy)
                    <option value="{{ $fy->id }}" {{ $fyId == $fy->id ? 'selected' : '' }}>{{ $fy->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white">
        <h3 class="card-title"><i class="fas fa-balance-scale mr-1"></i> Trial Balance</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm table-striped mb-0">
            <thead class="bg-light">
                <tr><th>Ledger</th><th>Nature</th><th class="text-right">Debit</th><th class="text-right">Credit</th></tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="text-muted text-capitalize">{{ $row['nature'] }}</td>
                    <td class="text-right">{{ $row['debit'] > 0 ? $currency.number_format($row['debit'], 2) : '' }}</td>
                    <td class="text-right">{{ $row['credit'] > 0 ? $currency.number_format($row['credit'], 2) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No ledger movement yet.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="bg-light">
                <tr class="font-weight-bold">
                    <td colspan="2">Total</td>
                    <td class="text-right">{{ $currency }}{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right">{{ $currency }}{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="card-footer">
        @if(abs($totalDebit - $totalCredit) < 0.01)
            <span class="text-success"><i class="fas fa-check-circle mr-1"></i> Balanced — Total Debit equals Total Credit.</span>
        @else
            <span class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Difference: {{ $currency }}{{ number_format(abs($totalDebit - $totalCredit), 2) }}</span>
        @endif
    </div>
</div>
@stop
