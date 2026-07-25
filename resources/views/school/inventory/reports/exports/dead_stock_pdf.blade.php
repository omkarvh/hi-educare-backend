<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Dead Stock / Non-moving Report</h4>
    <div class="meta">No movement in {{ $data['days'] }} days &middot; {{ $data['items']->count() }} item(s) &middot; Generated {{ now()->format('d M Y H:i') }}</div>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Unit</th><th class="text-right">Stock</th><th class="text-right">Stock Value</th></tr></thead>
        <tbody>
            @forelse($data['items'] as $i)
                <tr><td>{{ $i->name }}</td><td>{{ $i->category->name ?? 'N/A' }}</td><td>{{ $i->unit }}</td><td class="text-right">{{ $i->stock_quantity }}</td><td class="text-right">{{ number_format($i->stock_value, 2) }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center">No dead stock found.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
