@extends('adminlte::page')
@section('title', 'Defaulters List')
@section('plugins.DateRangePicker', true)

@section('content_header')
<x-reports.quick-menu />
<h3>Defaulters List</h3>
@stop

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title">Filter Records</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('school.reports.finance.defaulters-list') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-3">
                    <x-adminlte-select name="fee_type_id" label="Fee Type" required>
                        @foreach($fee_types as $type)
                        <option value="{{ $type->id }}" {{ request('fee_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    @php $config = ["singleDatePicker" => true, "showDropdowns" => true, "autoApply" => true, "locale" => ["format" => "MM/DD/YYYY"]]; @endphp
                    <x-adminlte-date-range name="as_of_date" label="As of Date" :config="$config" value="{{ request('as_of_date', now()->format('m/d/Y')) }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="class_id" label="{{ term('class') }} (Optional)" id="class_id">
                        <option value="">All @terms('class')</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="section_id" label="{{ term('section') }} (Optional)" id="section_id">
                        <option value="">All @terms('section')</option>
                    </x-adminlte-select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-2">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Generate</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Defaulters List</h3>
        <div class="d-flex" style="gap: 10px;">
            <form action="{{ route('school.reports.finance.export-excel.defaulters-list') }}" method="POST">
                @csrf
                <input type="hidden" name="fee_type_id" value="{{ request('fee_type_id') }}">
                <input type="hidden" name="as_of_date" value="{{ request('as_of_date') }}">
                <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-file-excel"></i> Export Excel</button>
            </form>
            <form action="{{ route('school.reports.finance.export.defaulters-list') }}" method="POST">
                @csrf
                <input type="hidden" name="fee_type_id" value="{{ request('fee_type_id') }}">
                <input type="hidden" name="as_of_date" value="{{ request('as_of_date') }}">
                <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
            </form>
        </div>
    </div>
    <div class="card-body">
        @if($reportData['defaulters']->isNotEmpty())
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Admission No.</th>
                    <th>Father's Phone</th>
                    <th>Due Date</th>
                    <th class="text-right">Amount Due</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reportData['defaulters'] as $item)
                <tr>
                    <td>{{ $item->studentFee->student->fullName ?? 'N/A' }}</td>
                    <td>{{ $item->studentFee->student->admission_no ?? 'N/A' }}</td>
                    <td>{{ $item->studentFee->student->father_phone ?? 'N/A' }}</td>
                    <td>{{ $item->due_date->format('d/m/Y') }}</td>
                    <td class="text-right">{{ config('school.currency_symbol') }}{{ number_format($item->due_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light">
                    <th colspan="4" class="text-right">Total Due Amount:</th>
                    <th class="text-right">{{ config('school.currency_symbol') }}{{ number_format($reportData['total_due'], 2) }}</th>
                </tr>
            </tfoot>
        </table>
        @else
        <div class="alert alert-success">No defaulters found for the selected criteria.</div>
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
        if (classId) {
            loadSections(classId, "{{ request('section_id') }}");
        }

        $('#class_id').on('change', function() {
            loadSections($(this).val());
        });

        function loadSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            sectionSelect.html('<option value="">All @terms('section')</option>'); // Start with All Sections
            if (!classId) return;

            $.get('/school/get-sections/' + classId, function(data) {
                $.each(data, function(key, value) {
                    var option = new Option(value.name, value.id);
                    if (selectedSectionId && value.id == selectedSectionId) {
                        $(option).prop('selected', true);
                    }
                    sectionSelect.append(option);
                });
            });
        }
    });
</script>
@endpush