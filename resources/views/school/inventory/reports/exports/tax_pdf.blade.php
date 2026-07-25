<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Tax (GST) Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; Tax collected Rs. {{ number_format($data['totalTax'], 2) }}</div>
    <table>
        <thead><tr><th>Invoice</th><th>Date</th><th>Buyer</th><th class="text-right">Taxable Value</th><th class="text-right">Tax</th><th class="text-right">Net</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ $r->invoice_number }}</td><td>{{ optional($r->created_at)->format('d M Y') }}</td><td>{{ $r->buyer_label }}</td><td class="text-right">{{ number_format($r->net_amount - $r->tax_amount, 2) }}</td><td class="text-right">{{ number_format($r->tax_amount, 2) }}</td><td class="text-right">{{ number_format($r->net_amount, 2) }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No taxed sales.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Total</td><td class="text-right">{{ number_format($data['taxableBase'], 2) }}</td><td class="text-right">{{ number_format($data['totalTax'], 2) }}</td><td class="text-right">{{ number_format($data['totalNet'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
