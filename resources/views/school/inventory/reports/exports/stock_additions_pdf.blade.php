<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Stock Additions Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} record(s)</div>
    <table>
        <thead><tr><th>Date</th><th>Item</th><th>Category</th><th>Supplier</th><th class="text-right">Qty</th><th class="text-right">Cost</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ optional($r->date)->format('d M Y') }}</td><td>{{ $r->item->name ?? 'Deleted item' }}</td><td>{{ $r->item->category->name ?? 'N/A' }}</td><td>{{ $r->supplier->name ?? '-' }}</td><td class="text-right">{{ $r->quantity }}</td><td class="text-right">{{ number_format($r->cost, 2) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No stock additions.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="4" class="text-right">Total</td><td class="text-right">{{ $data['totalQty'] }}</td><td class="text-right">{{ number_format($data['totalCost'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
