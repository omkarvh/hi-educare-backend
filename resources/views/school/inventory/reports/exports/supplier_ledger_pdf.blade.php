<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Supplier Ledger &mdash; {{ $data['supplier']->name }}</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; Closing Payable Rs. {{ number_format($data['closing'], 2) }}</div>
    <table>
        <thead><tr><th>Date</th><th>Particulars</th><th>Reference</th><th class="text-right">Debit (Paid)</th><th class="text-right">Credit (Billed)</th><th class="text-right">Balance</th></tr></thead>
        <tbody>
            @forelse($data['entries'] as $e)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($e['at'])->format('d M Y') }}</td><td>{{ $e['type'] }}</td><td>{{ $e['ref'] ?: '-' }}</td><td class="text-right">{{ $e['debit'] ? number_format($e['debit'], 2) : '' }}</td><td class="text-right">{{ $e['credit'] ? number_format($e['credit'], 2) : '' }}</td><td class="text-right">{{ number_format($e['balance'], 2) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No ledger entries.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Totals</td><td class="text-right">{{ number_format($data['totalDebit'], 2) }}</td><td class="text-right">{{ number_format($data['totalCredit'], 2) }}</td><td class="text-right">{{ number_format($data['closing'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
