@extends('adminlte::page')
@section('title', 'Apply for Leave')
@section('content_header')@stop
@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'apply-leave'])
    @include('school.partials._alerts')

    <div class="row">
        <!-- Application Form -->
        <div class="col-md-8 order-md-1">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-plane-departure"></i> Apply for Leave</div>
                </div>
                <form action="{{ route('school.apply-leave.store') }}" method="POST" id="apply-leave-form">
                    @csrf
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label for="leave_type_id">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type_id" id="leave_type_id" class="form-control" required>
                                <option value="">-- Select Leave Type --</option>
                                @foreach($balances as $bal)
                                    <option value="{{ $bal['leave_type']->id }}"
                                            data-remaining="{{ $bal['remaining'] }}"
                                            data-is-paid="{{ $bal['leave_type']->is_paid ? '1' : '0' }}">
                                        {{ $bal['leave_type']->name }}
                                        ({{ $bal['leave_type']->is_paid ? 'Paid' : 'Unpaid' }} - Remaining: {{ number_format((float) $bal['remaining'], 1) }} Days)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="start_date">Start Date <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" id="start_date" class="form-control" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="end_date">End Date <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" id="end_date" class="form-control" required>
                            </div>
                        </div>

                        <!-- Live Calculation Warning/Notification Widget -->
                        <div class="tpl-banner mb-3 d-none" id="calculation-widget">
                            <i class="fas fa-info-circle mr-1"></i>
                            Calculated Leave: <strong id="calculated-days">0</strong> Working Days (excluding weekly offs and holidays).
                            <span id="balance-warning" class="text-danger ml-2 font-weight-bold d-none">
                                <i class="fas fa-exclamation-triangle"></i> Insufficient balance!
                            </span>
                        </div>

                        <div class="form-group">
                            <label for="reason">Reason <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="4" placeholder="Please specify the reason for leave" required></textarea>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <a href="{{ route('school.apply-leave.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                        <button type="submit" class="btn tpl-btn-primary" id="submit-btn"><i class="fas fa-paper-plane mr-1"></i> Submit Request</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Live Balance Sidebar Card -->
        <div class="col-md-4 order-md-2">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-balance-scale"></i> Your Active Leave Balances</div>
                </div>
                <div class="tpl-card-body">
                    @if(empty($balances) || count($balances) === 0)
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-balance-scale"></i></div>
                            <div class="tpl-empty-title">No leave allocations found.</div>
                        </div>
                    @else
                    <table class="table tpl-table table-sm mb-0" style="width:100%">
                        <thead>
                            <tr>
                                <th>Leave Type</th>
                                <th class="text-center">Quota</th>
                                <th class="text-center">Used</th>
                                <th class="text-right">Remaining</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($balances as $bal)
                                <tr>
                                    <td>
                                        <strong>{{ $bal['leave_type']->name }}</strong>
                                        <br>
                                        @if($bal['leave_type']->is_paid)
                                            <span class="tpl-chip is-green">Paid</span>
                                        @else
                                            <span class="tpl-chip is-muted">Unpaid (LOP)</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">{{ number_format((float) $bal['total_allocated'], 1) }}</td>
                                    <td class="text-center align-middle text-danger">{{ number_format((float) $bal['used_days'], 1) }}</td>
                                    <td class="text-right align-middle font-weight-bold {{ $bal['remaining'] > 0 ? 'text-success' : 'text-muted' }}">
                                        {{ number_format((float) $bal['remaining'], 1) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
$(document).ready(function() {
    function calculateDays() {
        var start = $('#start_date').val();
        var end = $('#end_date').val();
        var leaveTypeId = $('#leave_type_id').val();

        if (!start || !end || !leaveTypeId) {
            $('#calculation-widget').addClass('d-none');
            return;
        }

        // Quick date validations
        if (new Date(start) > new Date(end)) {
            $('#calculation-widget').addClass('d-none');
            return;
        }

        // Show loading state
        $('#calculated-days').text('Calculating...');
        $('#calculation-widget').removeClass('d-none');
        $('#balance-warning').addClass('d-none');

        // Dynamically compute correct working days via AJAX from our calculator route
        $.ajax({
            url: "{{ route('school.hr-settings.preview') }}",
            type: "GET",
            data: {
                start_date: start,
                end_date: end
            },
            success: function(response) {
                if (response.success) {
                    var days = parseFloat(response.working_days);
                    $('#calculated-days').text(days);

                    // Check balance limit
                    var selectedOption = $('#leave_type_id option:selected');
                    var remaining = parseFloat(selectedOption.data('remaining'));
                    var isPaid = selectedOption.data('is-paid') === '1';

                    if (isPaid && days > remaining) {
                        $('#balance-warning').removeClass('d-none');
                        $('#submit-btn').prop('disabled', true);
                    } else {
                        $('#submit-btn').prop('disabled', false);
                    }
                } else {
                    $('#calculated-days').text('Error calculating');
                }
            },
            error: function() {
                $('#calculated-days').text('Error calculating');
            }
        });
    }

    $('#start_date, #end_date, #leave_type_id').change(calculateDays);
});
</script>
@stop
