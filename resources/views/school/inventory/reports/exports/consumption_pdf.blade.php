<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Consumption Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; Total consumed: {{ $data['total'] }}</div>

    <h4 style="text-align:left">By Category</h4>
    <table>
        <thead><tr><th>Category</th><th class="text-right">Qty</th></tr></thead>
        <tbody>@forelse($data['byCategory'] as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>

    <h4 style="text-align:left">By Recipient Type</h4>
    <table>
        <thead><tr><th>Recipient</th><th class="text-right">Qty</th></tr></thead>
        <tbody>@forelse($data['byRecipient'] as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>

    <h4 style="text-align:left">Top Items</h4>
    <table>
        <thead><tr><th>Item</th><th class="text-right">Qty</th></tr></thead>
        <tbody>@forelse($data['byItem']->take(25) as $name => $qty)<tr><td>{{ $name }}</td><td class="text-right">{{ $qty }}</td></tr>@empty<tr><td colspan="2" class="text-center">No data.</td></tr>@endforelse</tbody>
    </table>
</body>
</html>
