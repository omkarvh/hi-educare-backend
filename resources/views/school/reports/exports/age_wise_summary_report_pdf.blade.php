<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Age Wise Summary Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #999; padding: 4px; text-align: center; }
        .table th { background-color: #f2f2f2; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        h2, h4 { text-align: center; margin: 2px 0; }
        .meta { text-align: center; font-size: 12px; margin-bottom: 8px; }
    </style>
</head>
<body>
    <h2>{{ auth()->user()->school->name }}</h2>
    <h4>Age Wise Summary Report</h4>
    <div class="meta">Ages as on {{ $asOn->format('d-M-Y') }} &nbsp;|&nbsp; Session register</div>

    @if(empty($reportData['rows']))
        <p style="text-align:center;">No students found on the register for this session.</p>
    @else
    <table class="table">
        <thead>
            <tr>
                <th rowspan="2" class="text-left">Class / Section</th>
                @foreach($reportData['ages'] as $age)
                    <th colspan="3">{{ $age }} Yrs</th>
                @endforeach
                <th colspan="3">Overall</th>
                @if($reportData['hasUnknown'])<th rowspan="2">No DOB</th>@endif
            </tr>
            <tr>
                @foreach($reportData['ages'] as $age)
                    <th>F</th><th>M</th><th>T</th>
                @endforeach
                <th>F</th><th>M</th><th>T</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['rows'] as $row)
            <tr>
                <td class="text-left bold">{{ $row['class_name'] }} / {{ $row['section_name'] }}</td>
                @foreach($reportData['ages'] as $age)
                    @php $b = $row['ages'][$age] ?? ['f' => 0, 'm' => 0, 'total' => 0]; @endphp
                    <td>{{ $b['f'] ?: '' }}</td>
                    <td>{{ $b['m'] ?: '' }}</td>
                    <td>{{ $b['total'] ?: '' }}</td>
                @endforeach
                <td>{{ $row['row_total']['f'] }}</td>
                <td>{{ $row['row_total']['m'] }}</td>
                <td class="bold">{{ $row['row_total']['total'] }}</td>
                @if($reportData['hasUnknown'])<td>{{ $row['unknown'] ?: '' }}</td>@endif
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bold">
                <td class="text-left">Total</td>
                @foreach($reportData['ages'] as $age)
                    @php $c = $reportData['colTotals'][$age]; @endphp
                    <td>{{ $c['f'] }}</td>
                    <td>{{ $c['m'] }}</td>
                    <td>{{ $c['total'] }}</td>
                @endforeach
                <td>{{ $reportData['grandTotal']['f'] }}</td>
                <td>{{ $reportData['grandTotal']['m'] }}</td>
                <td>{{ $reportData['grandTotal']['total'] }}</td>
                @if($reportData['hasUnknown'])<td>{{ $reportData['grandTotal']['unknown'] }}</td>@endif
            </tr>
        </tfoot>
    </table>
    @endif
</body>
</html>
