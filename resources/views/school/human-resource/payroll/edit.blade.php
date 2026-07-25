@extends('adminlte::page')
@section('title', 'Edit Payroll')

@section('content_header')
    <h1>Edit Payroll for: {{ $payrollItem->payroll->month }} {{ $payrollItem->payroll->year }}</h1>
@stop

@section('content')
@include('school.partials._alerts')
<form action="{{ route('school.payroll-item.update', $payrollItem->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="tpl-card">
        <div class="tpl-card-body tpl-form">
            {{-- Staff & Attendance Details --}}
            <div class="row p-2 mb-3" style="border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); background: var(--tpl-bg-soft);">
                <div class="col-md-2 text-center align-self-center">
                    <img src="{{ $payrollItem->staff->photo ? \App\Support\Media::url($payrollItem->staff->photo) : asset('img/default-avatar.png') }}" class="img-circle" alt="Staff Image" style="width: 80px; height: 80px; object-fit: cover;">
                </div>
                {{-- Staff Info --}}
                <div class="col-md-5" style="font-size: 0.9rem;">
                    <table class="table table-sm table-borderless my-auto">
                        <tr><th style="width: 30%;">Name</th><td>: {{ $payrollItem->staff->user->name }}</td></tr>
                        <tr><th>Staff ID</th><td>: {{ $payrollItem->staff->staff_id_card ?? 'N/A' }}</td></tr>
                        <tr><th>Phone</th><td>: {{ $payrollItem->staff->phone }}</td></tr>
                        <tr><th>Email</th><td>: {{ $payrollItem->staff->user->email }}</td></tr>
                        <tr><th>Department</th><td>: {{ $payrollItem->staff->department }}</td></tr>
                        <tr><th>Designation</th><td>: {{ $payrollItem->staff->designation }}</td></tr>
                    </table>
                </div>
                {{-- Attendance Summary --}}
                <div class="col-md-5 align-self-center">
                    <table class="table table-sm tpl-table text-center mb-0" style="background:#fff;">
                        <thead>
                            <tr><th colspan="6">Attendance Summary for {{ $payrollItem->payroll->month }}</th></tr>
                            <tr><th>Present</th><th>Half Day</th><th>Absent</th><th>Late</th><th>Holidays</th><th>Payable / Working</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $attendanceSummary['present'] }}</td>
                                <td>{{ $attendanceSummary['half_day'] ?? 0 }}</td>
                                <td>{{ $attendanceSummary['absent'] }}</td>
                                <td>{{ $attendanceSummary['late'] }}</td>
                                <td>{{ ($attendanceSummary['holidays'] ?? 0) + ($attendanceSummary['weekly_offs'] ?? 0) }}</td>
                                <td><strong>{{ rtrim(rtrim(number_format((float) $attendanceSummary['payable'], 1), '0'), '.') }} / {{ $attendanceSummary['total_days'] }}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="row">
                        {{-- Earnings Column --}}
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="mb-0">Earnings</h5>
                                <button type="button" class="btn btn-sm tpl-btn-ghost add-row" data-type="earnings"><i class="fas fa-plus"></i></button>
                            </div>
                            <table class="table table-sm" id="earnings-table">
                                <tbody>
                                    {{-- THE FIX: Use the casted attribute '$payrollItem->earnings' instead of getRawOriginal --}}
                                    @foreach((array) $payrollItem->earnings as $name => $amount)
                                    <tr>
                                        <td><input type="text" class="form-control form-control-sm" value="{{ $name }}" readonly></td>
                                        <td><input type="number" class="form-control form-control-sm text-right" value="{{ $amount }}" readonly></td>
                                        <td></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{-- Deductions Column --}}
                        <div class="col-md-6">
                             <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="mb-0">Deductions</h5>
                                <button type="button" class="btn btn-sm tpl-btn-ghost add-row" data-type="deductions"><i class="fas fa-plus"></i></button>
                            </div>
                             <table class="table table-sm" id="deductions-table">
                                <tbody>
                                     {{-- THE FIX: Use the casted attribute '$payrollItem->deductions' instead of getRawOriginal --}}
                                     @foreach((array) $payrollItem->deductions as $name => $amount)
                                    <tr>
                                        <td><input type="text" class="form-control form-control-sm" value="{{ $name }}" readonly></td>
                                        <td><input type="number" class="form-control form-control-sm text-right" value="{{ $amount }}" readonly></td>
                                        <td></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Payroll Summary --}}
                <div class="col-md-4">
                    <div class="tpl-card" style="background: var(--tpl-bg-soft);">
                        <div class="tpl-card-head"><div class="tpl-card-title"><i class="fas fa-receipt"></i> Payroll Summary</div></div>
                        <div class="tpl-card-body">
                            <table class="table table-sm">
                                <tr><td>Basic Salary</td><td class="text-right" id="summary-basic">{{ number_format($payrollItem->basic_salary, 2) }}</td></tr>
                                <tr><td>Total Earning</td><td class="text-right" id="summary-earning">{{ number_format($payrollItem->total_earnings, 2) }}</td></tr>
                                <tr><td>Total Deduction</td><td class="text-right" id="summary-deduction">{{ number_format($payrollItem->total_deductions, 2) }}</td></tr>
                                <tr class="font-weight-bold"><td>Gross Salary</td><td class="text-right" id="summary-gross">{{ number_format($payrollItem->total_earnings, 2) }}</td></tr>
                                <tr><td>Attendance Deduction</td><td class="text-right text-danger" id="summary-attendance-deduction">(-) {{ number_format($payrollItem->attendance_deduction, 2) }}</td></tr>
                                <tr class="font-weight-bold text-white" style="background: var(--tpl-grad);"><td>Net Salary</td><td class="text-right" id="summary-net">{{ number_format($payrollItem->net_salary, 2) }}</td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.payroll.show', $payrollItem->payroll_id) }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
$(document).ready(function() {
    // This JavaScript code remains the same as the previous correct version.
    
    // Add a new row for earnings or deductions
    function addRow(type) {
        const tableBody = $(`#${type}-table tbody`);
        const newRow = `
            <tr>
                <td><input type="text" name="${type}_name[]" class="form-control form-control-sm" placeholder="Title" required></td>
                <td><input type="number" step="0.01" name="${type}_amount[]" class="form-control form-control-sm text-right payroll-recalculate" placeholder="0.00" required></td>
                <td><button type="button" class="btn btn-xs btn-danger remove-row"><i class="fas fa-times"></i></button></td>
            </tr>`;
        tableBody.append(newRow);
    }

    $('.add-row').on('click', function() { addRow($(this).data('type')); });
    $('table').on('click', '.remove-row', function() { $(this).closest('tr').remove(); calculateSummary(); });
    $('table').on('keyup change', '.payroll-recalculate', function() { calculateSummary(); });

    function calculateSummary() {
        // Get initial values from the controller (these are the pro-rated, calculated values)
        let total_earnings_base = parseFloat('{{ $payrollItem->total_earnings }}') || 0;
        let total_deductions_base = parseFloat('{{ $payrollItem->total_deductions }}') || 0;

        // Get only the values from the dynamically added rows
        let new_earnings = 0;
        $('#earnings-table tbody input[name^="earnings_amount"]').each(function() { new_earnings += parseFloat($(this).val()) || 0; });

        let new_deductions = 0;
        $('#deductions-table tbody input[name^="deductions_amount"]').each(function() { new_deductions += parseFloat($(this).val()) || 0; });
        
        // Final calculations are now simpler: base + new adjustments
        let final_total_earnings = total_earnings_base + new_earnings;
        let final_total_deductions = total_deductions_base + new_deductions;
        let net_salary = final_total_earnings - final_total_deductions;
        
        // Update the summary display with formatting
        $('#summary-earning').text(final_total_earnings.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#summary-gross').text(final_total_earnings.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#summary-deduction').text(final_total_deductions.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#summary-net').text(net_salary.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    // Run the calculation on page load to initialize the summary
    calculateSummary();
});
</script>
@stop