<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Stock Adjustments Report</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} adjustment(s)</div>
    <table>
        <thead><tr><th>Date</th><th>Item</th><th>Reason</th><th class="text-right">Qty Change</th><th>Notes</th><th>By</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ optional($r->created_at)->format('d M Y') }}</td><td>{{ $r->item->name ?? 'Deleted item' }}</td><td>{{ ucwords(str_replace('_',' ',$r->reason)) }}</td><td class="text-right">{{ $r->quantity_change > 0 ? '+' : '' }}{{ $r->quantity_change }}</td><td>{{ $r->notes ?? '-' }}</td><td>{{ $r->adjustedBy->name ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center">No adjustments.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
