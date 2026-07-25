<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Vendor Collections Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; Total collected Rs. {{ number_format($data['total'], 2) }}</div>
    <table>
        <thead><tr><th>Vendor</th><th class="text-right">Sales Count</th><th class="text-right">Amount Collected</th></tr></thead>
        <tbody>
            @forelse($data['byVendor'] as $vendor => $v)
                <tr><td>{{ $vendor }}</td><td class="text-right">{{ $v['count'] }}</td><td class="text-right">{{ number_format($v['amount'], 2) }}</td></tr>
            @empty
                <tr><td colspan="3" class="text-center">No vendor-on-behalf sales.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td class="text-right">Total</td><td></td><td class="text-right">{{ number_format($data['total'], 2) }}</td></tr></tfoot>
    </table>
</body>
</html>
