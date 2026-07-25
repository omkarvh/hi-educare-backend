@extends('adminlte::page')
@section('title', 'Payroll Details')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Payroll for {{ $payroll->month }} {{ $payroll->year }}</h1>
        <a href="{{ route('school.payroll.index') }}" class="btn tpl-btn-ghost">Back to Payroll List</a>
    </div>
@stop

@section('content')
    @include('school.partials._alerts')
    <div class="tpl-card">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-file-invoice-dollar"></i> Payroll Summary</div>
        </div>
        <div class="tpl-card-body">
            <div class="table-responsive">
                <table class="table tpl-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th>Gross Salary</th>
                            <th>Days Worked</th>
                            <th>Attendance Deduction</th>
                            <th>Statutory Deductions</th>
                            <th>Other Deductions</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($payroll->items as $item)
                        <tr>
                            <td>{{ optional(optional($item->staff)->user)->name ?? 'Deleted Staff' }}</td>
                            <td>{{ number_format($item->total_earnings, 2) }}</td>
                            <td>{{ $item->days_worked }} / {{ $item->total_working_days ?? $item->total_days_in_month }}</td>
                            <td class="text-danger">{{ number_format($item->attendance_deduction, 2) }}</td>
                            <td>
                                <div class="text-xs text-muted">
                                    @if($item->pf_deduction > 0) <span>PF: {{ number_format($item->pf_deduction, 2) }}</span><br> @endif
                                    @if($item->esi_deduction > 0) <span>ESI: {{ number_format($item->esi_deduction, 2) }}</span><br> @endif
                                    @if($item->pt_deduction > 0) <span>PT: {{ number_format($item->pt_deduction, 2) }}</span><br> @endif
                                    @if($item->tds_deduction > 0) <span>TDS: {{ number_format($item->tds_deduction, 2) }}</span> @endif
                                </div>
                            </td>
                            <td>{{ number_format($item->total_deductions - ($item->pf_deduction + $item->esi_deduction + $item->pt_deduction + $item->tds_deduction), 2) }}</td>
                            <td><strong>{{ number_format($item->net_salary, 2) }}</strong></td>
                            <td><span class="tpl-chip {{ $item->status == 'paid' ? 'is-green' : 'is-amber' }}">{{ ucfirst($item->status) }}</span></td>
                            <td class="text-nowrap">
                                @if($item->status == 'unpaid')
                                    <a href="{{ route('school.payroll-item.edit', $item->id) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                    <button class="btn btn-sm tpl-btn-primary pay-btn" data-toggle="modal" data-target="#paySalaryModal" data-payslip-id="{{ $item->id }}">Pay</button>
                                @endif
                                <a href="{{ route('school.payslip.show', $item->id) }}" class="btn btn-sm tpl-btn-ghost" target="_blank">View Payslip</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- Modal for Confirming Salary Payment -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="paySalaryModal" tabindex="-1" role="dialog" aria-labelledby="paySalaryModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title" id="paySalaryModalLabel">Proceed with Payment</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                {{-- The form's action attribute will be set dynamically by JavaScript --}}
                <form method="POST" id="pay-salary-form">
                    @csrf
                    <div class="modal-body tpl-form">
                        <p>Are you sure you want to mark this salary as paid?</p>
                        <div class="form-group">
                            <label for="payment_date">Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn tpl-btn-primary">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // When a "Pay" button is clicked, this script gets the unique payslip ID
        // and sets it as the action URL for the modal's form.
        $('.pay-btn').click(function () {
            let payslipId = $(this).data('payslip-id');
            let actionUrl = `{{ url('school/payslip') }}/${payslipId}/pay`;
            $('#pay-salary-form').attr('action', actionUrl);
        });
    });
</script>
@stop
