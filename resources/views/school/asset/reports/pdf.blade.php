<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #222; }
        h2 { margin: 0 0 2px; font-size: 16px; }
        .muted { color: #666; font-size: 10px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f1f1; font-size: 9px; text-transform: uppercase; }
        td { font-size: 9px; }
        tr:nth-child(even) td { background: #fafafa; }
    </style>
</head>
<body>
    <h2>{{ $title }}</h2>
    <div class="muted">
        {{ $school->name ?? 'School' }} · Generated {{ now()->format('d M Y, H:i') }} · {{ count($rows) }} record(s)
    </div>
    <table>
        <thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}" style="text-align:center;">No data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
