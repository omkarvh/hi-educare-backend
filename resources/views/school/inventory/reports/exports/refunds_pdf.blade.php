<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Refunds Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} refund(s) &middot; Total Rs. {{ number_format($data['total'], 2) }}</div>
    <table>
        <thead><tr><th>Invoice</th><th>Refunded On</th><th>Buyer</th><th class="text-right">Amount</th><th>Notes</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ $r->invoice_number }}</td><td>{{ optional($r->updated_at)->format('d M Y') }}</td><td>{{ $r->buyer_label }}</td><td class="text-right">{{ number_format($r->net_amount, 2) }}</td><td>{{ $r->notes ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center">No refunds.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Total</td><td class="text-right">{{ number_format($data['total'], 2) }}</td><td></td></tr></tfoot>
    </table>
</body>
</html>
