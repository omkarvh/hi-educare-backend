@extends('adminlte::page')

@section('title', 'Head-wise Fee Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>Head-wise Fee Report</h1>
    </div>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Report</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.finance.head-wise-fee-report') }}" method="GET" class="row">
                <input type="hidden" name="filter" value="1">
                
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Academic Session</label>
                        <select name="academic_session_id" class="form-control select2" required>
                            @foreach($sessions as $session)
                                <option value="{{ $session->id }}" {{ request('academic_session_id') == $session->id ? 'selected' : ($session->is_current ? 'selected' : '') }}>
                                    {{ $session->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label>@term('class') (Optional)</label>
                        <select name="class_id" class="form-control select2" id="class_selector">
                            <option value="">All @terms('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label>@term('section') (Optional)</label>
                        <select name="section_id" class="form-control select2" id="section_selector">
                            <option value="">All @terms('section')</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-search mr-1"></i> Generate</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(isset($reportData))
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title text-primary font-weight-bold">
                    <i class="fas fa-table mr-1"></i> Head-wise Summary
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('school.reports.finance.export-head-wise-fee-report', request()->all()) }}" class="btn btn-sm btn-danger" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr class="bg-navy text-white">
                                <th>#</th>
                                <th>Fee Head</th>
                                <th class="text-right">Gross Due (Assigned)</th>
                                <th class="text-right">Concession</th>
                                <th class="text-right">Actual Due</th>
                                <th class="text-right">Received</th>
                                <th class="text-right">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['summary'] as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $item->head_name }}</strong></td>
                                    <td class="text-right">{{ number_format($item->gross_due, 2) }}</td>
                                    <td class="text-right text-success">-{{ number_format($item->concession, 2) }}</td>
                                    <td class="text-right font-weight-bold text-primary">{{ number_format($item->actual_due, 2) }}</td>
                                    <td class="text-right text-info">{{ number_format($item->received, 2) }}</td>
                                    <td class="text-right text-danger font-weight-bold">{{ number_format($item->balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">No data found for the selected filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportData['summary']) > 0)
                            <tfoot class="bg-light">
                                <tr class="font-weight-bold">
                                    <th colspan="2" class="text-right">GRAND TOTAL:</th>
                                    <th class="text-right">{{ number_format($reportData['totals']->gross_due, 2) }}</th>
                                    <th class="text-right text-success">-{{ number_format($reportData['totals']->concession, 2) }}</th>
                                    <th class="text-right text-primary">{{ number_format($reportData['totals']->actual_due, 2) }}</th>
                                    <th class="text-right text-info">{{ number_format($reportData['totals']->received, 2) }}</th>
                                    <th class="text-right text-danger" style="font-size: 1.1rem;">
                                        {{ auth()->user()->school->currency_symbol }}{{ number_format($reportData['totals']->balance, 2) }}
                                    </th>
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
            $('.select2').select2();

            $('#class_selector').change(function() {
                let classId = $(this).val();
                let sectionSelector = $('#section_selector');
                sectionSelector.empty().append('<option value="">All @terms('section')</option>');

                if (classId) {
                    $.get('{{ url("school/get-sections") }}/' + classId, function(data) {
                        $.each(data, function(index, section) {
                            sectionSelector.append('<option value="' + section.id + '">' + section.name + '</option>');
                        });
                        @if(request('section_id'))
                            sectionSelector.val('{{ request("section_id") }}').trigger('change');
                        @endif
                    });
                }
            });

            @if(request('class_id'))
                $('#class_selector').trigger('change');
            @endif
        });
    </script>
@stop
