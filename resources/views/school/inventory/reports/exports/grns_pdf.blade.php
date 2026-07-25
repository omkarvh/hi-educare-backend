<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Goods Received (GRN) Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} GRN(s)</div>
    <table>
        <thead><tr><th>GRN Number</th><th>PO Number</th><th>Supplier</th><th>Received Date</th><th class="text-right">Received</th><th class="text-right">Rejected</th><th>Received By</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ $r->grn_number }}</td><td>{{ $r->purchaseOrder->po_number ?? '-' }}</td><td>{{ $r->purchaseOrder->supplier->name ?? '-' }}</td><td>{{ optional($r->received_date)->format('d M Y') }}</td><td class="text-right">{{ $r->items->sum('quantity_received') }}</td><td class="text-right">{{ $r->items->sum('quantity_rejected') }}</td><td>{{ $r->receivedBy->name ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="7" class="text-center">No goods receipts.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
