<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Stock Valuation Report</h4>
    <div class="meta">Total Stock Value: Rs. {{ number_format($data['totalValue'], 2) }} &middot; Generated {{ now()->format('d M Y H:i') }}</div>
    <table>
        <thead><tr><th>Item</th><th>SKU</th><th>Unit</th><th class="text-right">Qty</th><th class="text-right">Unit Price</th><th class="text-right">Stock Value</th></tr></thead>
        <tbody>
            @foreach($data['groups'] as $g)
                <tr class="group"><td colspan="6">{{ $g['category'] }}</td></tr>
                @foreach($g['items'] as $i)
                    <tr><td>{{ $i->name }}</td><td>{{ $i->sku ?? '-' }}</td><td>{{ $i->unit }}</td><td class="text-right">{{ $i->stock_quantity }}</td><td class="text-right">{{ number_format($i->unit_price, 2) }}</td><td class="text-right">{{ number_format($i->stock_value, 2) }}</td></tr>
                @endforeach
                <tr><td colspan="3" class="text-right">Sub-total</td><td class="text-right">{{ $g['qty'] }}</td><td></td><td class="text-right">{{ number_format($g['value'], 2) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="3" class="text-right">Grand Total</td><td class="text-right">{{ $data['totalQty'] }}</td><td></td><td class="text-right">{{ number_format($data['totalValue'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
