<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Low Stock / Reorder Report</h4>
    <div class="meta">{{ $items->count() }} item(s) &middot; Generated {{ now()->format('d M Y H:i') }}</div>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Unit</th><th class="text-right">In Stock</th><th class="text-right">Min Level</th><th class="text-right">Shortfall</th></tr></thead>
        <tbody>
            @forelse($items as $i)
                <tr><td>{{ $i->name }}</td><td>{{ $i->category->name ?? 'N/A' }}</td><td>{{ $i->unit }}</td><td class="text-right">{{ $i->stock_quantity }}</td><td class="text-right">{{ $i->minimum_stock_level }}</td><td class="text-right">{{ max(0, $i->minimum_stock_level - $i->stock_quantity) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No low-stock items.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
