<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Sales Summary</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['count'] }} sale(s) &middot; Net Rs. {{ number_format($data['total'], 2) }}</div>

    <h4 style="text-align:left">By Day</h4>
    <table>
        <thead><tr><th>Date</th><th class="text-right">Sales</th><th class="text-right">Net</th></tr></thead>
        <tbody>@forelse($data['byDay'] as $day => $v)<tr><td>{{ \Illuminate\Support\Carbon::parse($day)->format('d M Y') }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">{{ number_format($v['net'], 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>

    <h4 style="text-align:left">By Payment Mode</h4>
    <table>
        <thead><tr><th>Mode</th><th class="text-right">Sales</th><th class="text-right">Net</th></tr></thead>
        <tbody>@forelse($data['byPayment'] as $mode => $v)<tr><td>{{ ucfirst($mode) }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">{{ number_format($v['net'], 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>

    <h4 style="text-align:left">Top Items</h4>
    <table>
        <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Total</th></tr></thead>
        <tbody>@forelse($data['byItem']->take(25) as $i)<tr><td>{{ $i->item_name }}</td><td class="text-right">{{ $i->qty }}</td><td class="text-right">{{ number_format($i->total, 2) }}</td></tr>@empty<tr><td colspan="3" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>
</body>
</html>
