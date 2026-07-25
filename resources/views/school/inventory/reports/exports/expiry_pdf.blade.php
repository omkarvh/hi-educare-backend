<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Expiry Report</h4>
    <div class="meta">{{ $data['items']->count() }} item(s) &middot; Generated {{ now()->format('d M Y H:i') }}</div>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th class="text-right">Qty</th><th>Expiry Date</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($data['items'] as $i)
                <tr><td>{{ $i->name }}</td><td>{{ $i->category->name ?? 'N/A' }}</td><td class="text-right">{{ $i->stock_quantity }}</td><td>{{ optional($i->expiry_date)->format('d M Y') }}</td><td>{{ $i->is_expired ? 'Expired' : 'Expiring' }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center">No items.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
