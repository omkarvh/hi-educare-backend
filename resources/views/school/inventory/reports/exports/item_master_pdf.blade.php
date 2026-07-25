<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Item Master / Catalog</h4>
    <div class="meta">{{ $items->count() }} item(s) &middot; Generated {{ now()->format('d M Y H:i') }}</div>
    <table>
        <thead><tr><th>Item</th><th>SKU</th><th>Category</th><th>Type</th><th>Unit</th><th class="text-right">Unit Price</th><th class="text-right">Selling</th><th class="text-right">Stock</th><th>Location</th><th>Active</th></tr></thead>
        <tbody>
            @forelse($items as $i)
                <tr>
                    <td>{{ $i->name }}</td><td>{{ $i->sku ?? '-' }}</td><td>{{ $i->category->name ?? 'N/A' }}</td>
                    <td>{{ ucfirst($i->item_type) }}</td><td>{{ $i->unit }}</td>
                    <td class="text-right">{{ number_format($i->unit_price, 2) }}</td>
                    <td class="text-right">{{ $i->selling_price !== null ? number_format($i->selling_price, 2) : '-' }}</td>
                    <td class="text-right">{{ $i->stock_quantity }}</td><td>{{ $i->location ?? '-' }}</td><td>{{ $i->is_active ? 'Yes' : 'No' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center">No items.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
