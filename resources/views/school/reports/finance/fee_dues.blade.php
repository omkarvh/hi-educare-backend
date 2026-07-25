@extends('adminlte::page')
@section('title', 'Fee Dues Report')

@section('content_header')
<x-reports.quick-menu />
<h3>Fee Dues Report</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.fee-dues') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    <x-adminlte-select2 name="class_id[]" label="{{ term('class') }}" id="class_id" multiple="multiple" data-placeholder="Select {{ terms('class') }}">
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ in_array($class->id, request('class_id', [])) ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select2>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select2 name="section_id[]" label="{{ term('section') }}" id="section_id" multiple="multiple" data-placeholder="Select {{ terms('section') }}">
                        <!-- Options loaded via JS -->
                    </x-adminlte-select2>
                </div>
                <div class="col-md-4">
                    @php
                        $config = [
                            "timePicker" => false,
                            "startDate" => "js:moment().startOf('month')",
                            "endDate" => "js:moment().endOf('month')",
                            "locale" => ["format" => "MM/DD/YYYY"],
                        ];
                    @endphp
                    <x-adminlte-date-range name="date_range" label="Due Date Range (Optional)" id="date_range" :config="$config" value="{{ request('date_range') }}">
                        <x-slot name="prependSlot">
                            <div class="input-group-text bg-gradient-primary">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                        </x-slot>
                    </x-adminlte-date-range>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary btn-block">Generate Report</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Fee Dues List</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.fee-dues') }}" method="POST">
                @csrf
                @foreach((array)request('class_id', []) as $cid)
                    <input type="hidden" name="class_id[]" value="{{ $cid }}">
                @endforeach
                @foreach((array)request('section_id', []) as $sid)
                    <input type="hidden" name="section_id[]" value="{{ $sid }}">
                @endforeach
                @if(request('date_range'))
                    <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                @endif
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.fee-dues') }}" method="POST">
                @csrf
                @foreach((array)request('class_id', []) as $cid)
                    <input type="hidden" name="class_id[]" value="{{ $cid }}">
                @endforeach
                @foreach((array)request('section_id', []) as $sid)
                    <input type="hidden" name="section_id[]" value="{{ $sid }}">
                @endforeach
                @if(request('date_range'))
                    <input type="hidden" name="date_range" value="{{ request('date_range') }}">
                @endif
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($reportData['dues']->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="bg-primary text-white">
                    <tr>
                        <th>Student Name</th>
                        <th>Roll No</th>
                        <th>Father Name</th>
                        <th>Fee Group</th>
                        <th class="text-right">Total Amount</th>
                        <th class="text-right">Discount</th>
                        <th class="text-right">Paid Amount</th>
                        <th class="text-right">Due Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reportData['dues'] as $due)
                    <tr>
                        <td>{{ $due->student->fullName }}</td>
                        <td>{{ $due->student->roll_no }}</td>
                        <td>{{ $due->student->father_name }}</td>
                        <td>{{ $due->feeGroup->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($due->total_amount, 2) }}</td>
                        <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($due->discount_amount, 2) }}</td>
                        <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($due->paid_amount, 2) }}</td>
                        <td class="text-right font-weight-bold text-danger">{{ config('school.currency_symbol') }}{{ number_format($due->due_amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-light">
                        <th colspan="7" class="text-right">Total Due:</th>
                        <th class="text-right text-danger">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_due'], 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        @else
        <div class="alert alert-warning">No fee dues found for the selected criteria.</div>
        @endif
    </div>
</div>
@endif
@stop

@push('js')
<script>
    $(document).ready(function() {
        // Class-Section dropdown logic
        var classId = $('#class_id').val();
        var selectedSections = @json(request('section_id', []));

        if (classId && classId.length > 0) {
            loadSections(classId.join(','), selectedSections);
        }

        $('#class_id').on('change', function() {
            var selectedClasses = $(this).val();
            if(selectedClasses && selectedClasses.length > 0) {
                loadSections(selectedClasses.join(','));
            } else {
                $('#section_id').empty();
                $('#section_id').trigger('change');
            }
        });

        function loadSections(classIds, selectedSectionIds = []) {
            var sectionSelect = $('#section_id');
            sectionSelect.empty(); // Clear existing options
            
            $.get('/school/get-sections/' + classIds, function(data) {
                var isMultiClass = classIds.toString().includes(',');

                $.each(data, function(key, value) {
                    var displayName = value.name;
                    // Prevent confusion when multiple classes have the same section names
                    if (isMultiClass && value.school_class) {
                        displayName = value.school_class.name + ' - ' + value.name;
                    }

                    var option = new Option(displayName, value.id, false, false);
                    if (selectedSectionIds.length > 0 && selectedSectionIds.includes(value.id.toString())) {
                        option.selected = true;
                    }
                    sectionSelect.append(option);
                });
                // Trigger change to update Select2 UI
                sectionSelect.trigger('change');
            });
        }
    });
</script>
@endpush