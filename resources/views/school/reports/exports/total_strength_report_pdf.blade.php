<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Total Strength Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #000; padding: 6px; text-align: center; }
        .table th { background-color: #e9ecef; }
        .text-left { text-align: left !important; }
        .font-weight-bold { font-weight: bold; }
        .bg-light { background-color: #f8f9fa; }
        .bg-dark { background-color: #343a40; color: #fff; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        .school-name { font-size: 20px; font-weight: bold; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Total @term('class')-wise Strength Report</h4>
    <p style="text-align: center;">As of {{ now()->format('d F, Y') }}</p>

    <table class="table">
        <thead>
            <tr>
                <th rowspan="2" class="text-left" style="width: 25%">@term('class') (@term('section'))</th>
                <th colspan="3">Gender Distribution</th>
                @if(count($reportData['categories']) > 0)
                    <th colspan="{{ count($reportData['categories']) }}">Category Distribution</th>
                @endif
                @if(count($reportData['religions']) > 0)
                    <th colspan="{{ count($reportData['religions']) }}">Religion Distribution</th>
                @endif
            </tr>
            <tr>
                <th>Boys</th>
                <th>Girls</th>
                <th class="font-weight-bold">Total</th>
                @foreach($reportData['categories'] as $cat)
                    <th>{{ $cat->name }}</th>
                @endforeach
                @foreach($reportData['religions'] as $rel)
                    <th>{{ $rel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['strength'] as $row)
                <tr>
                    <td class="text-left font-weight-bold">{{ $row['class_name'] }} ({{ $row['section_name'] }})</td>
                    <td>{{ $row['boys'] }}</td>
                    <td>{{ $row['girls'] }}</td>
                    <td class="font-weight-bold bg-light">{{ $row['total'] }}</td>
                    @foreach($reportData['categories'] as $cat)
                        <td>{{ $row['categories'][$cat->id] }}</td>
                    @endforeach
                    @foreach($reportData['religions'] as $rel)
                        <td>{{ $row['religions'][$rel] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if(count($reportData['strength']) > 0)
            <tfoot>
                <tr class="bg-dark text-white font-weight-bold">
                    <td class="text-left">GRAND TOTAL</td>
                    <td>{{ $reportData['grandTotals']['boys'] }}</td>
                    <td>{{ $reportData['grandTotals']['girls'] }}</td>
                    <td>{{ $reportData['grandTotals']['total'] }}</td>
                    @foreach($reportData['categories'] as $cat)
                        <td>{{ $reportData['grandTotals']['categories'][$cat->id] }}</td>
                    @endforeach
                    @foreach($reportData['religions'] as $rel)
                        <td>{{ $reportData['grandTotals']['religions'][$rel] }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
