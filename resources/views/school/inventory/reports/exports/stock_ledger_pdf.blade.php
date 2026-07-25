<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Stock Ledger &mdash; {{ $data['item']->name }}</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; Current stock: {{ $data['item']->stock_quantity }}</div>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-right">In</th><th class="text-right">Out</th><th class="text-right">Balance</th></tr></thead>
        <tbody>
            @forelse($data['movements'] as $m)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($m['at'])->format('d M Y') }}</td><td>{{ $m['type'] }}</td><td>{{ $m['ref'] ?: '-' }}</td><td class="text-right">{{ $m['in'] ?: '' }}</td><td class="text-right">{{ $m['out'] ?: '' }}</td><td class="text-right">{{ $m['balance'] }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No movements.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Totals</td><td class="text-right">{{ $data['totalIn'] }}</td><td class="text-right">{{ $data['totalOut'] }}</td><td></td></tr></tfoot>
    </table>
</body>
</html>
