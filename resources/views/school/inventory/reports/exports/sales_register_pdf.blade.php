<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Sales Register</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} sale(s)</div>
    <table>
        <thead><tr><th>Invoice</th><th>Date</th><th>Buyer</th><th>Payment</th><th class="text-right">Gross</th><th class="text-right">Disc</th><th class="text-right">Tax</th><th class="text-right">Net</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ $r->invoice_number }}</td><td>{{ optional($r->created_at)->format('d M Y') }}</td><td>{{ $r->buyer_label }}</td><td>{{ ucfirst($r->payment_mode) }}</td><td class="text-right">{{ number_format($r->total_amount, 2) }}</td><td class="text-right">{{ number_format($r->discount_amount, 2) }}</td><td class="text-right">{{ number_format($r->tax_amount, 2) }}</td><td class="text-right">{{ number_format($r->net_amount, 2) }}</td><td>{{ ucfirst($r->status) }}</td></tr>
            @empty
                <tr><td colspan="9" class="text-center">No sales.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="4" class="text-right">Total</td><td class="text-right">{{ number_format($data['totalGross'], 2) }}</td><td class="text-right">{{ number_format($data['totalDisc'], 2) }}</td><td class="text-right">{{ number_format($data['totalTax'], 2) }}</td><td class="text-right">{{ number_format($data['totalNet'], 2) }}</td><td></td></tr></tfoot>
    </table>
</body>
</html>
