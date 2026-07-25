<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Supplier Outstanding / Payables</h4>
    <div class="meta">Balance Due Rs. {{ number_format($data['totalBalance'], 2) }} &middot; Billed Rs. {{ number_format($data['totalValue'], 2) }} / Paid Rs. {{ number_format($data['totalPaid'], 2) }}</div>
    <table>
        <thead><tr><th>Supplier / PO</th><th class="text-right">PO Total</th><th class="text-right">Paid</th><th class="text-right">Balance Due</th></tr></thead>
        <tbody>
            @forelse($data['bySupplier'] as $supplier => $g)
                <tr class="group"><td>{{ $supplier }}</td><td class="text-right">{{ number_format($g['total'], 2) }}</td><td class="text-right">{{ number_format($g['paid'], 2) }}</td><td class="text-right">{{ number_format($g['balance'], 2) }}</td></tr>
                @foreach($g['rows'] as $r)
                    <tr><td>&nbsp;&nbsp;{{ $r['po']->po_number }}</td><td class="text-right">{{ number_format($r['total'], 2) }}</td><td class="text-right">{{ number_format($r['paid'], 2) }}</td><td class="text-right">{{ number_format($r['balance'], 2) }}</td></tr>
                @endforeach
            @empty
                <tr><td colspan="4" class="text-center">No outstanding purchase orders.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td class="text-right">Grand Total</td><td class="text-right">{{ number_format($data['totalValue'], 2) }}</td><td class="text-right">{{ number_format($data['totalPaid'], 2) }}</td><td class="text-right">{{ number_format($data['totalBalance'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
