@extends('adminlte::page')

@section('title', 'Fees Analysis Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1 class="text-navy font-weight-bold"><i class="fas fa-file-excel mr-2 text-success"></i>Fees Analysis Report</h1>
    </div>
@stop

@section('content')
    <style>
        /* Dense frozen-column matrix — scoped to Fees Analysis Report only */
        .fees-matrix-scroll { max-height: 72vh; overflow: auto; }
        .fees-dense { border-collapse: separate; border-spacing: 0; font-size: 0.76rem; margin-bottom: 0; }
        .fees-dense th, .fees-dense td {
            padding: 3px 8px !important;
            line-height: 1.2;
            vertical-align: middle;
            border: 1px solid #dee2e6;
        }
        /* Sticky header (two stacked rows) */
        .fees-dense thead th { position: sticky; z-index: 3; }
        .fees-dense thead tr:first-child th { top: 0; height: 30px; }
        .fees-dense thead tr:nth-child(2) th { top: 30px; }
        /* Sticky grand-total footer */
        .fees-dense tfoot th { position: sticky; bottom: 0; z-index: 3; }
        /* Frozen identity columns */
        .fees-dense .freeze-col { position: sticky; background: #fff; }
        .fees-dense tbody .freeze-col, .fees-dense tfoot .freeze-col { z-index: 2; }
        .fees-dense thead .freeze-col { z-index: 5; background: #001f3f; }
        .fees-dense .freeze-1 { left: 0;    width: 44px;  min-width: 44px; }
        .fees-dense .freeze-2 { left: 44px;  width: 120px; min-width: 120px; }
        .fees-dense .freeze-3 { left: 164px; width: 200px; min-width: 200px; border-right: 2px solid #adb5bd; }
        /* Zebra + hover, kept in sync on the frozen cells */
        .fees-dense tbody tr:nth-child(even) td,
        .fees-dense tbody tr:nth-child(even) .freeze-col { background: #f7f8fa; }
        .fees-dense tbody tr:hover td,
        .fees-dense tbody tr:hover .freeze-col { background: #e8f0fe; }

        /* Compact filter card (PTM-style) */
        .fees-filter-card { border: 1px solid #e3e6ea; }
        .filter-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: #6c757d;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .mode-tile {
            border: 1px solid #ced4da;
            background: #fff;
            color: #495057;
            font-size: 12px;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 6px;
            transition: all .12s ease;
        }
        .mode-tile:hover { background: #f1f3f5; }
        .mode-tile.active {
            background: #007bff;
            border-color: #007bff;
            color: #fff;
            box-shadow: 0 1px 3px rgba(0,123,255,.35);
        }
    </style>
    @php $gb = request('group_by', 'fee_heads'); @endphp
    <div class="card shadow-sm mb-4 fees-filter-card">
        <div class="card-body py-3">
            <form action="{{ route('school.reports.finance.fees-analysis') }}" method="GET" id="feesAnalysisForm">
                <input type="hidden" name="filter" value="1">
                <input type="hidden" name="group_by" id="groupByInput" value="{{ $gb }}">

                {{-- View-mode selection cards --}}
                <div class="mb-3">
                    <label class="filter-label d-block mb-1"><i class="fas fa-th-large mr-1"></i> View Mode</label>
                    <div class="d-inline-flex flex-wrap mode-group" style="gap: 6px;">
                        @foreach([
                            'fee_heads'  => ['Fee Heads', 'fa-tags'],
                            'months'     => ['Months', 'fa-calendar-alt'],
                            'both'       => ['Heads + Months', 'fa-th'],
                            'session'    => ['Whole Session', 'fa-layer-group'],
                            'date_range' => ['Date Range', 'fa-calendar-week'],
                        ] as $value => $meta)
                            <button type="button" class="btn mode-tile {{ $gb === $value ? 'active' : '' }}" data-mode="{{ $value }}">
                                <i class="fas {{ $meta[1] }} mr-1"></i> {{ $meta[0] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filters --}}
                <div class="form-row align-items-end">
                    <div class="col-md-2 mb-2">
                        <label class="filter-label">Academic Session <span class="text-danger">*</span></label>
                        <select name="academic_session_id" class="form-control form-control-sm select2" required>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}" {{ request('academic_session_id') == $session->id ? 'selected' : ($session->is_current ? 'selected' : '') }}>
                                    {{ $session->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-2">
                        <label class="filter-label">@term('class') &amp; @term('section')</label>
                        <select name="class_section_ids[]" class="form-control form-control-sm select2" multiple="multiple" data-placeholder="All {{ terms('class') }} & {{ terms('section') }}">
                            @foreach($classes as $class)
                                @foreach($class->sections as $section)
                                    @php $val = "{$class->id}-{$section->id}"; @endphp
                                    <option value="{{ $val }}" {{ is_array(request('class_section_ids')) && in_array($val, request('class_section_ids')) ? 'selected' : '' }}>
                                        {{ $class->name }} - {{ $section->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-2">
                        <label class="filter-label">Fee Heads</label>
                        <select name="fee_type_ids[]" class="form-control form-control-sm select2" multiple="multiple" data-placeholder="All Fee Heads">
                            @foreach($allFeeTypes as $feeType)
                                <option value="{{ $feeType->id }}" {{ is_array(request('fee_type_ids')) && in_array($feeType->id, request('fee_type_ids')) ? 'selected' : '' }}>
                                    {{ $feeType->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 mb-2 date-range-field" style="{{ $gb === 'date_range' ? '' : 'display:none;' }}">
                        <label class="filter-label">From <span class="text-danger">*</span></label>
                        <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-md-2 mb-2 date-range-field" style="{{ $gb === 'date_range' ? '' : 'display:none;' }}">
                        <label class="filter-label">To <span class="text-danger">*</span></label>
                        <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
                    </div>

                    <div class="col-md-2 mb-2">
                        <button type="submit" class="btn btn-primary btn-sm btn-block">
                            <i class="fas fa-sync-alt mr-1"></i> Generate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h3 class="card-title text-navy font-weight-bold mb-0">
                    <i class="fas fa-table mr-1 text-success"></i> Fees Analysis Matrix
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.finance.export-fees-analysis-pdf', request()->all()) }}" class="btn btn-danger font-weight-bold shadow-sm mr-1" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                    <a href="{{ route('school.reports.finance.export-fees-analysis', request()->all()) }}" class="btn btn-success font-weight-bold shadow-sm">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="fees-matrix-scroll">
                    <table class="table table-bordered mb-0 text-nowrap fees-dense">
                        <thead>
                            <tr class="bg-navy text-white text-center">
                                <th rowspan="2" class="align-middle freeze-col freeze-1">#</th>
                                <th rowspan="2" class="align-middle freeze-col freeze-2">Admission No</th>
                                <th rowspan="2" class="align-middle text-left freeze-col freeze-3">Student Name</th>
                                <th rowspan="2" class="align-middle" style="min-width: 85px;">@term('class')</th>
                                <th rowspan="2" class="align-middle" style="min-width: 70px;">@term('section')</th>

                                {{-- Fee Heads Group --}}
                                @if($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both')
                                    @foreach($reportData['feeTypes'] as $ft)
                                        <th colspan="5" class="bg-gradient-indigo text-white align-middle" style="border-bottom: 2px solid rgba(255,255,255,0.3);">
                                            {{ $ft->name }}
                                        </th>
                                    @endforeach
                                @endif

                                {{-- Months Group --}}
                                @if($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both')
                                    @foreach($reportData['months'] as $m)
                                        <th colspan="5" class="bg-gradient-olive text-white align-middle" style="border-bottom: 2px solid rgba(255,255,255,0.3);">
                                            {{ $m->name }}
                                        </th>
                                    @endforeach
                                @endif

                                {{-- Aggregate Group (Whole Session / Date Range) --}}
                                @if($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range')
                                    @foreach($reportData['aggregates'] as $agg)
                                        <th colspan="5" class="bg-gradient-teal text-white align-middle" style="border-bottom: 2px solid rgba(255,255,255,0.3);">
                                            {{ $agg->name }}
                                        </th>
                                    @endforeach
                                @endif
                            </tr>
                            <tr class="bg-light text-center font-weight-bold">
                                {{-- Fee Heads Subheaders --}}
                                @if($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both')
                                    @foreach($reportData['feeTypes'] as $ft)
                                        <th class="text-right text-muted" style="font-size: 0.8rem; min-width: 90px;">Assigned</th>
                                        <th class="text-right text-info" style="font-size: 0.8rem; min-width: 90px;">Concession</th>
                                        <th class="text-right text-warning" style="font-size: 0.8rem; min-width: 90px;">Fine</th>
                                        <th class="text-right text-success" style="font-size: 0.8rem; min-width: 90px;">Paid</th>
                                        <th class="text-right text-danger" style="font-size: 0.8rem; min-width: 90px;">Due</th>
                                    @endforeach
                                @endif

                                {{-- Months Subheaders --}}
                                @if($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both')
                                    @foreach($reportData['months'] as $m)
                                        <th class="text-right text-muted" style="font-size: 0.8rem; min-width: 90px;">Assigned</th>
                                        <th class="text-right text-info" style="font-size: 0.8rem; min-width: 90px;">Concession</th>
                                        <th class="text-right text-warning" style="font-size: 0.8rem; min-width: 90px;">Fine</th>
                                        <th class="text-right text-success" style="font-size: 0.8rem; min-width: 90px;">Paid</th>
                                        <th class="text-right text-danger" style="font-size: 0.8rem; min-width: 90px;">Due</th>
                                    @endforeach
                                @endif

                                {{-- Aggregate Subheaders --}}
                                @if($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range')
                                    @foreach($reportData['aggregates'] as $agg)
                                        <th class="text-right text-muted" style="font-size: 0.8rem; min-width: 90px;">Assigned</th>
                                        <th class="text-right text-info" style="font-size: 0.8rem; min-width: 90px;">Concession</th>
                                        <th class="text-right text-warning" style="font-size: 0.8rem; min-width: 90px;">Fine</th>
                                        <th class="text-right text-success" style="font-size: 0.8rem; min-width: 90px;">Paid</th>
                                        <th class="text-right text-danger" style="font-size: 0.8rem; min-width: 90px;">Due</th>
                                    @endforeach
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['rows'] as $row)
                                <tr class="align-middle">
                                    <td class="text-center text-muted freeze-col freeze-1">{{ $loop->iteration }}</td>
                                    <td class="text-center freeze-col freeze-2"><strong>{{ $row->admission_no }}</strong></td>
                                    <td class="freeze-col freeze-3"><strong>{{ $row->student_name }}</strong></td>
                                    <td class="text-center">{{ $row->class_name }}</td>
                                    <td class="text-center">{{ $row->section_name }}</td>

                                    {{-- Fee Heads Values --}}
                                    @if($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both')
                                        @foreach($reportData['feeTypes'] as $ft)
                                            <td class="text-right text-muted">{{ number_format($row->fee_heads[$ft->id]->amount, 2) }}</td>
                                            <td class="text-right text-info">{{ $row->fee_heads[$ft->id]->concession > 0 ? number_format($row->fee_heads[$ft->id]->concession, 2) : '-' }}</td>
                                            <td class="text-right text-warning">{{ $row->fee_heads[$ft->id]->fine > 0 ? number_format($row->fee_heads[$ft->id]->fine, 2) : '-' }}</td>
                                            <td class="text-right text-success font-weight-bold">{{ number_format($row->fee_heads[$ft->id]->paid, 2) }}</td>
                                            <td class="text-right {{ $row->fee_heads[$ft->id]->due > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                                {{ number_format($row->fee_heads[$ft->id]->due, 2) }}
                                            </td>
                                        @endforeach
                                    @endif

                                    {{-- Months Values --}}
                                    @if($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both')
                                        @foreach($reportData['months'] as $m)
                                            <td class="text-right text-muted">{{ number_format($row->months[$m->id]->amount, 2) }}</td>
                                            <td class="text-right text-info">{{ $row->months[$m->id]->concession > 0 ? number_format($row->months[$m->id]->concession, 2) : '-' }}</td>
                                            <td class="text-right text-warning">{{ $row->months[$m->id]->fine > 0 ? number_format($row->months[$m->id]->fine, 2) : '-' }}</td>
                                            <td class="text-right text-success font-weight-bold">{{ number_format($row->months[$m->id]->paid, 2) }}</td>
                                            <td class="text-right {{ $row->months[$m->id]->due > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                                {{ number_format($row->months[$m->id]->due, 2) }}
                                            </td>
                                        @endforeach
                                    @endif

                                    {{-- Aggregate Values --}}
                                    @if($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range')
                                        @foreach($reportData['aggregates'] as $agg)
                                            <td class="text-right text-muted">{{ number_format($row->aggregates[$agg->id]->amount, 2) }}</td>
                                            <td class="text-right text-info">{{ $row->aggregates[$agg->id]->concession > 0 ? number_format($row->aggregates[$agg->id]->concession, 2) : '-' }}</td>
                                            <td class="text-right text-warning">{{ $row->aggregates[$agg->id]->fine > 0 ? number_format($row->aggregates[$agg->id]->fine, 2) : '-' }}</td>
                                            <td class="text-right text-success font-weight-bold">{{ number_format($row->aggregates[$agg->id]->paid, 2) }}</td>
                                            <td class="text-right {{ $row->aggregates[$agg->id]->due > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                                {{ number_format($row->aggregates[$agg->id]->due, 2) }}
                                            </td>
                                        @endforeach
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    @php
                                        $colsCount = 5;
                                        if ($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both') {
                                            $colsCount += count($reportData['feeTypes']) * 5;
                                        }
                                        if ($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both') {
                                            $colsCount += count($reportData['months']) * 5;
                                        }
                                        if ($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range') {
                                            $colsCount += count($reportData['aggregates']) * 5;
                                        }
                                    @endphp
                                    <td colspan="{{ $colsCount }}" class="text-center py-5 text-muted">
                                        <i class="fas fa-exclamation-triangle fa-2x mb-3 text-warning d-block"></i>
                                        No fee records found for the selected session and criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData['rows']) > 0)
                            <tfoot class="bg-light font-weight-bold" style="border-top: 2px solid #dee2e6;">
                                <tr class="align-middle">
                                    <th colspan="5" class="text-right text-navy" style="font-size: 1rem;">GRAND TOTAL:</th>
                                    
                                    {{-- Fee Heads Column Totals --}}
                                    @if($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both')
                                        @foreach($reportData['feeTypes'] as $ft)
                                            <th class="text-right text-muted">{{ number_format($reportData['columnTotals']['fee_heads'][$ft->id]->amount, 2) }}</th>
                                            <th class="text-right text-info" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['fee_heads'][$ft->id]->concession, 2) }}</th>
                                            <th class="text-right text-warning" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['fee_heads'][$ft->id]->fine, 2) }}</th>
                                            <th class="text-right text-success" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['fee_heads'][$ft->id]->paid, 2) }}</th>
                                            <th class="text-right text-danger" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['fee_heads'][$ft->id]->due, 2) }}</th>
                                        @endforeach
                                    @endif

                                    {{-- Months Column Totals --}}
                                    @if($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both')
                                        @foreach($reportData['months'] as $m)
                                            <th class="text-right text-muted">{{ number_format($reportData['columnTotals']['months'][$m->id]->amount, 2) }}</th>
                                            <th class="text-right text-info" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['months'][$m->id]->concession, 2) }}</th>
                                            <th class="text-right text-warning" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['months'][$m->id]->fine, 2) }}</th>
                                            <th class="text-right text-success" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['months'][$m->id]->paid, 2) }}</th>
                                            <th class="text-right text-danger" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['months'][$m->id]->due, 2) }}</th>
                                        @endforeach
                                    @endif

                                    {{-- Aggregate Column Totals --}}
                                    @if($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range')
                                        @foreach($reportData['aggregates'] as $agg)
                                            <th class="text-right text-muted">{{ number_format($reportData['columnTotals']['aggregates'][$agg->id]->amount, 2) }}</th>
                                            <th class="text-right text-info" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['aggregates'][$agg->id]->concession, 2) }}</th>
                                            <th class="text-right text-warning" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['aggregates'][$agg->id]->fine, 2) }}</th>
                                            <th class="text-right text-success" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['aggregates'][$agg->id]->paid, 2) }}</th>
                                            <th class="text-right text-danger" style="font-size: 0.95rem;">{{ number_format($reportData['columnTotals']['aggregates'][$agg->id]->due, 2) }}</th>
                                        @endforeach
                                    @endif
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif
@stop

@section('js')
    <script>
        $(function () {
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            // Segmented "View Mode" selection cards
            function applyMode(mode) {
                $('#groupByInput').val(mode);
                $('.mode-tile').removeClass('active');
                $('.mode-tile[data-mode="' + mode + '"]').addClass('active');
                $('.date-range-field').toggle(mode === 'date_range');
            }

            $('.mode-tile').on('click', function () {
                applyMode($(this).data('mode'));
            });

            // Sync date-range visibility on initial load
            applyMode($('#groupByInput').val() || 'fee_heads');
        });
    </script>
@stop
