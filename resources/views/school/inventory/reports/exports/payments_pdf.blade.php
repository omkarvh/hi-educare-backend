<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Supplier Payment Register</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} payment(s) &middot; Total Rs. {{ number_format($data['total'], 2) }}</div>
    <table>
        <thead><tr><th>Date</th><th>Supplier</th><th>PO Number</th><th class="text-right">Amount</th><th>Mode</th><th>Reference</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ optional($r->payment_date)->format('d M Y') }}</td><td>{{ $r->supplier->name ?? '-' }}</td><td>{{ $r->purchaseOrder->po_number ?? '-' }}</td><td class="text-right">{{ number_format($r->amount, 2) }}</td><td>{{ ucwords(str_replace('_',' ',$r->payment_mode)) }}</td><td>{{ $r->reference_number ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No payments.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Total</td><td class="text-right">{{ number_format($data['total'], 2) }}</td><td colspan="2"></td></tr></tfoot>
    </table>
</body>
</html>
