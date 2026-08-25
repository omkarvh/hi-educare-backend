@extends('adminlte::page')
@section('title', 'Age Wise Summary Report')

@section('content_header')
    <x-reports.quick-menu />
    <h3>Age Wise Summary Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Options</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.student-info.age-wise-summary-report') }}" method="GET" class="form-inline">
            <label class="mr-2" for="as_on_date">Ages as on</label>
            <input type="date" id="as_on_date" name="as_on_date" class="form-control mr-2"
                   value="{{ request('as_on_date', $asOn->format('Y-m-d')) }}">
            <button type="submit" class="btn btn-primary mr-2">Generate</button>
            <span class="text-muted">Counts follow the current session register. Age is whole years on the chosen date.</span>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">
            Age Wise Summary &mdash; as on {{ $asOn->format('d-M-Y') }}
        </h3>
        <form action="{{ route('school.reports.student-info.export.age-wise-summary-report') }}" method="POST">
            @csrf
            <input type="hidden" name="as_on_date" value="{{ $asOn->format('Y-m-d') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        @if(empty($reportData['rows']))
            <p class="text-center text-muted my-4">No students found on the register for this session.</p>
        @else
        <table class="table table-bordered table-sm text-center mb-0" style="white-space: nowrap;">
            <thead class="thead-light">
                <tr>
                    <th rowspan="2" class="align-middle text-left">@term('class') / @term('section')</th>
                    @foreach($reportData['ages'] as $age)
                        <th colspan="3">{{ $age }} Years</th>
                    @endforeach
                    <th colspan="3" class="bg-light">Overall Total</th>
                    @if($reportData['hasUnknown'])
                        <th rowspan="2" class="align-middle" title="Date of birth missing">No DOB</th>
                    @endif
                </tr>
                <tr>
                    @foreach($reportData['ages'] as $age)
                        <th>F</th><th>M</th><th>Total</th>
                    @endforeach
                    <th>F</th><th>M</th><th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['rows'] as $row)
                <tr>
                    <td class="text-left font-weight-bold">{{ $row['class_name'] }} / {{ $row['section_name'] }}</td>
                    @foreach($reportData['ages'] as $age)
                        @php $b = $row['ages'][$age] ?? ['f' => 0, 'm' => 0, 'total' => 0]; @endphp
                        <td>{{ $b['f'] ?: '' }}</td>
                        <td>{{ $b['m'] ?: '' }}</td>
                        <td class="{{ $b['total'] ? 'font-weight-bold' : 'text-muted' }}">{{ $b['total'] ?: '0' }}</td>
                    @endforeach
                    <td class="bg-light">{{ $row['row_total']['f'] }}</td>
                    <td class="bg-light">{{ $row['row_total']['m'] }}</td>
                    <td class="bg-light font-weight-bold">{{ $row['row_total']['total'] }}</td>
                    @if($reportData['hasUnknown'])
                        <td>{{ $row['unknown'] ?: '' }}</td>
                    @endif
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-weight-bold bg-light">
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
                    @if($reportData['hasUnknown'])
                        <td>{{ $reportData['grandTotal']['unknown'] }}</td>
                    @endif
                </tr>
            </tfoot>
        </table>
        @endif
    </div>
</div>
@stop
