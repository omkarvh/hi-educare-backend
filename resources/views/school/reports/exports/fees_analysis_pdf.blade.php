<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Fees Analysis Report</title>
    @php
        $gb = $reportData['groupBy'];
        $modeLabel = [
            'fee_heads'  => 'Fee Heads',
            'months'     => 'Months',
            'both'       => 'Fee Heads & Months',
            'session'    => 'Whole Session',
            'date_range' => 'Date Range',
        ][$gb] ?? 'Summary';

        $showFeeHeads   = ($gb === 'fee_heads' || $gb === 'both');
        $showMonths     = ($gb === 'months' || $gb === 'both');
        $showAggregates = ($gb === 'session' || $gb === 'date_range');
    @endphp
    <style>
        body { font-family: sans-serif; font-size: 8px; color: #222; }
        h2, h4 { text-align: center; margin: 0 0 4px; }
        .school-name { font-size: 16px; font-weight: bold; }
        .sub { text-align: center; font-size: 9px; margin: 0 0 8px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .table th, .table td { border: 0.5px solid #999; padding: 2px 4px; }
        .table thead th { background-color: #2f3a4b; color: #fff; text-align: center; }
        .table thead .grp-head { background-color: #17a2b8; }
        .table thead .sub-head { background-color: #eef0f2; color: #333; font-size: 7.5px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .b { font-weight: bold; }
        .muted { color: #6c757d; }
        .green { color: #1e7e34; }
        .red { color: #c0392b; }
        tfoot td { background-color: #f1f3f5; font-weight: bold; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: right; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Fees Analysis Report</h4>
    <p class="sub">
        <strong>Session:</strong> {{ $sessionName }} &nbsp;|&nbsp;
        <strong>View:</strong> {{ $modeLabel }}
        @if($showAggregates && $reportData['aggregates']->isNotEmpty())
            &nbsp;|&nbsp; {{ $reportData['aggregates']->first()->name }}
        @endif
    </p>

    <table class="table">
        <thead>
            <tr>
                <th rowspan="2">#</th>
                <th rowspan="2">Admission No</th>
                <th rowspan="2">Student Name</th>
                <th rowspan="2">@term('class')</th>
                <th rowspan="2">@term('section')</th>

                @if($showFeeHeads)
                    @foreach($reportData['feeTypes'] as $ft)
                        <th colspan="5" class="grp-head">{{ $ft->name }}</th>
                    @endforeach
                @endif
                @if($showMonths)
                    @foreach($reportData['months'] as $m)
                        <th colspan="5" class="grp-head">{{ $m->name }}</th>
                    @endforeach
                @endif
                @if($showAggregates)
                    @foreach($reportData['aggregates'] as $agg)
                        <th colspan="5" class="grp-head">{{ $agg->name }}</th>
                    @endforeach
                @endif
            </tr>
            <tr>
                @php $groupCount = ($showFeeHeads ? count($reportData['feeTypes']) : 0) + ($showMonths ? count($reportData['months']) : 0) + ($showAggregates ? count($reportData['aggregates']) : 0); @endphp
                @for($i = 0; $i < $groupCount; $i++)
                    <th class="sub-head text-right">Assigned</th>
                    <th class="sub-head text-right">Concession</th>
                    <th class="sub-head text-right">Fine</th>
                    <th class="sub-head text-right">Paid</th>
                    <th class="sub-head text-right">Due</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @forelse($reportData['rows'] as $row)
                <tr>
                    <td class="text-center muted">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $row->admission_no }}</td>
                    <td class="b">{{ $row->student_name }}</td>
                    <td class="text-center">{{ $row->class_name }}</td>
                    <td class="text-center">{{ $row->section_name }}</td>

                    @php
                        $cellGroups = [];
                        if ($showFeeHeads) { foreach ($reportData['feeTypes'] as $ft) { $cellGroups[] = $row->fee_heads[$ft->id]; } }
                        if ($showMonths) { foreach ($reportData['months'] as $m) { $cellGroups[] = $row->months[$m->id]; } }
                        if ($showAggregates) { foreach ($reportData['aggregates'] as $agg) { $cellGroups[] = $row->aggregates[$agg->id]; } }
                    @endphp
                    @foreach($cellGroups as $c)
                        <td class="text-right muted">{{ number_format($c->amount, 2) }}</td>
                        <td class="text-right green">{{ $c->concession > 0 ? number_format($c->concession, 2) : '-' }}</td>
                        <td class="text-right">{{ $c->fine > 0 ? number_format($c->fine, 2) : '-' }}</td>
                        <td class="text-right b">{{ number_format($c->paid, 2) }}</td>
                        <td class="text-right {{ $c->due > 0 ? 'red b' : 'muted' }}">{{ number_format($c->due, 2) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + $groupCount * 5 }}" class="text-center" style="padding: 20px;">
                        No fee records found for the selected session and criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($reportData['rows']) > 0)
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right">GRAND TOTAL:</td>
                    @php
                        $totalGroups = [];
                        if ($showFeeHeads) { foreach ($reportData['feeTypes'] as $ft) { $totalGroups[] = $reportData['columnTotals']['fee_heads'][$ft->id]; } }
                        if ($showMonths) { foreach ($reportData['months'] as $m) { $totalGroups[] = $reportData['columnTotals']['months'][$m->id]; } }
                        if ($showAggregates) { foreach ($reportData['aggregates'] as $agg) { $totalGroups[] = $reportData['columnTotals']['aggregates'][$agg->id]; } }
                    @endphp
                    @foreach($totalGroups as $t)
                        <td class="text-right">{{ number_format($t->amount, 2) }}</td>
                        <td class="text-right">{{ number_format($t->concession, 2) }}</td>
                        <td class="text-right">{{ number_format($t->fine, 2) }}</td>
                        <td class="text-right">{{ number_format($t->paid, 2) }}</td>
                        <td class="text-right">{{ number_format($t->due, 2) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="footer">Generated on: {{ now()->format('d M Y, h:i A') }}</div>
</body>
</html>
