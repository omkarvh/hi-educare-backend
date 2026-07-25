@extends('apps.financial_analytics.layout')

@section('fa_content')
@php $cur = auth()->user()->school->currency_symbol ?? '₹'; @endphp

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h3 class="card-title"><i class="fas fa-file-export mr-1"></i> Export Vouchers to Tally</h3>
            </div>
            <form method="POST" action="{{ route('school.apps.fa.export.tally') }}">
                @csrf
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>From</label>
                            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control">
                        </div>
                        <div class="form-group col-md-4">
                            <label>To</label>
                            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Quick pick (Financial Year)</label>
                            <select class="form-control" onchange="if(this.value){var v=this.value.split('|');document.getElementsByName('start_date')[0].value=v[0];document.getElementsByName('end_date')[0].value=v[1];}">
                                <option value="">— choose —</option>
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->start_date->format('Y-m-d') }}|{{ $fy->end_date->format('Y-m-d') }}">{{ $fy->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <label class="d-block">Voucher types</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="types[]" value="receipt" id="t_receipt" {{ in_array('receipt', $types) ? 'checked' : '' }}>
                        <label class="form-check-label" for="t_receipt">Receipts (fees &amp; income)</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="types[]" value="payment" id="t_payment" {{ in_array('payment', $types) ? 'checked' : '' }}>
                        <label class="form-check-label" for="t_payment">Payments (expenses)</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" name="types[]" value="journal" id="t_journal" {{ in_array('journal', $types) ? 'checked' : '' }}>
                        <label class="form-check-label" for="t_journal">Journals (adjustments)</label>
                    </div>

                    <div class="form-group mt-3 mb-0">
                        <label class="d-block">Format</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="format" value="xml" id="f_xml" checked>
                            <label class="form-check-label" for="f_xml">Tally XML (import-ready)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="format" value="csv" id="f_csv">
                            <label class="form-check-label" for="f_csv">CSV (Excel review)</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ route('school.apps.fa.export.index') }}?start_date={{ $startDate }}&end_date={{ $endDate }}" class="btn btn-light btn-sm">
                        <i class="fas fa-sync mr-1"></i> Refresh summary
                    </a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-download mr-1"></i> Download Vouchers</button>
                </div>
            </form>
        </div>

        <div class="card shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1"><i class="fas fa-list-ul mr-1"></i> Ledger Masters</h6>
                    <small class="text-muted">Import this once in Tally first, so vouchers map to the right ledgers.</small>
                </div>
                <form method="POST" action="{{ route('school.apps.fa.export.masters') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark btn-sm"><i class="fas fa-download mr-1"></i> Export Masters</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Pre-export summary --}}
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h3 class="card-title"><i class="fas fa-clipboard-check mr-1"></i> What you'll export</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="bg-light"><tr><th>Voucher type</th><th class="text-right">Count</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                    @forelse($summary['types'] as $t)
                        <tr>
                            <td>{{ $t['label'] }}</td>
                            <td class="text-right">{{ $t['count'] }}</td>
                            <td class="text-right">{{ $cur }}{{ number_format($t['amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No vouchers in this range.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot class="bg-light">
                        <tr class="font-weight-bold">
                            <td>{{ $summary['voucher_count'] }} vouchers</td>
                            <td class="text-right" colspan="2">
                                Dr {{ $cur }}{{ number_format($summary['total_debit'], 2) }} /
                                Cr {{ $cur }}{{ number_format($summary['total_credit'], 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-footer">
                @if(abs($summary['total_debit'] - $summary['total_credit']) < 0.01)
                    <span class="text-success"><i class="fas fa-check-circle mr-1"></i> Books balanced — safe to export.</span>
                @else
                    <span class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Imbalance detected — review before exporting.</span>
                @endif
            </div>
        </div>
    </div>
</div>
@stop
