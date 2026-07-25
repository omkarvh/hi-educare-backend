<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Purchase Order Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} PO(s) &middot; Total Rs. {{ number_format($data['totalValue'], 2) }}</div>
    <table>
        <thead><tr><th>PO Number</th><th>Supplier</th><th>Order Date</th><th>Expected</th><th>Status</th><th class="text-right">Ordered</th><th class="text-right">Received</th><th class="text-right">Total</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ $r->po_number }}</td><td>{{ $r->supplier->name ?? '-' }}</td><td>{{ optional($r->order_date)->format('d M Y') }}</td><td>{{ optional($r->expected_delivery_date)->format('d M Y') ?? '-' }}</td><td>{{ ucwords(str_replace('_',' ',$r->status)) }}</td><td class="text-right">{{ $r->items->sum('quantity_ordered') }}</td><td class="text-right">{{ $r->items->sum('quantity_received') }}</td><td class="text-right">{{ number_format($r->total_amount, 2) }}</td></tr>
            @empty
                <tr><td colspan="8" class="text-center">No purchase orders.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="7" class="text-right">Total</td><td class="text-right">{{ number_format($data['totalValue'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
