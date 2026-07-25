<!DOCTYPE html>
<html>
<head><meta charset="utf-8">@include('school.inventory.reports.exports._styles')</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name }}</h2>
    <h4>Issue &amp; Return Register</h4>
    <div class="meta">{{ $data['start']->format('d M Y') }} to {{ $data['end']->format('d M Y') }} &middot; {{ $data['rows']->count() }} record(s) &middot; Total Qty {{ $data['totalQty'] }}</div>
    <table>
        <thead><tr><th>Issue Date</th><th>Item</th><th>Recipient</th><th>Type</th><th class="text-right">Qty</th><th>Return Date</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($data['rows'] as $r)
                <tr><td>{{ optional($r->issue_date)->format('d M Y') }}</td><td>{{ $r->item->name ?? 'Deleted item' }}</td><td>{{ $r->issued_to_name }}</td><td>{{ ucfirst($r->issued_to_type) }}</td><td class="text-right">{{ $r->quantity }}</td><td>{{ optional($r->return_date)->format('d M Y') ?? '-' }}</td><td>{{ ucfirst($r->status) }}</td></tr>
            @empty
                <tr><td colspan="7" class="text-center">No records.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
