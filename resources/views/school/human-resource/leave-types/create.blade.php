@extends('adminlte::page')
@section('title', 'Add Leave Type')
@section('content_header')@stop
@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'leave-types'])
    @include('school.partials._alerts')

    <div class="row">
        <div class="col-lg-8">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-list-ul"></i> Add New Leave Type</div>
                </div>
                <form action="{{ route('school.leave-types.store') }}" method="POST">
                    @csrf
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label for="name">Leave Type Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g., Casual Leave" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="is_paid" value="0">
                                <input type="checkbox" name="is_paid" value="1" class="custom-control-input" id="is_paid">
                                <label class="custom-control-label" for="is_paid">Is Paid Leave?</label>
                            </div>
                            <small class="form-text text-muted">If enabled, days taken under this leave type will be counted as payable days during payroll generation.</small>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="default_yearly_quota">Default Yearly Quota (Days) <span class="text-danger">*</span></label>
                                <input type="number" name="default_yearly_quota" step="0.5" min="0" value="0.0" class="form-control" required>
                                <small class="form-text text-muted">Initial annual quota (supports half days, e.g. 12.5)</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="accrual_frequency">Accrual Frequency <span class="text-danger">*</span></label>
                                <select name="accrual_frequency" class="form-control" required>
                                    <option value="accrued_fully">Accrued Fully (Granted at Start of Year)</option>
                                    <option value="accrued_monthly_pro_rata">Accrued Monthly Pro-Rata (e.g. 1/12th per Month)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <div class="custom-control custom-switch mt-4">
                                    <input type="hidden" name="enable_carry_forward" value="0">
                                    <input type="checkbox" name="enable_carry_forward" value="1" class="custom-control-input" id="enable_carry_forward">
                                    <label class="custom-control-label" for="enable_carry_forward">Enable Carry-Forward?</label>
                                </div>
                                <small class="form-text text-muted">If enabled, unused days carry over to the next academic/calendar year.</small>
                            </div>
                            <div class="form-group col-md-6" id="max_carry_forward_div" style="display:none;">
                                <label for="max_carry_forward_days">Maximum Carry-Forward Days</label>
                                <input type="number" name="max_carry_forward_days" step="0.5" min="0" class="form-control" placeholder="Leave blank for unlimited">
                                <small class="form-text text-muted">Cap on maximum days carried forward.</small>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <a href="{{ route('school.leave-types.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-lightbulb"></i> Tips</div>
                    <ul class="tpl-tips">
                        <li><strong>Paid vs Unpaid:</strong> Paid leave days count as payable days in payroll; unpaid leave (LOP) reduces the month's salary.</li>
                        <li><strong>Yearly quota:</strong> The number of days each staff member gets per year. Half days like 12.5 are supported.</li>
                        <li><strong>Monthly pro-rata:</strong> Staff earn 1/12th of the quota each month — useful for new joiners mid-year.</li>
                        <li><strong>Carry-forward:</strong> Lets unused days roll into next year. Set a cap to avoid large accumulated balances.</li>
                        <li>Common setups: Casual Leave (paid, 12/yr), Sick Leave (paid, 10/yr), Leave Without Pay (unpaid).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    $('#enable_carry_forward').change(function() {
        if ($(this).is(':checked')) {
            $('#max_carry_forward_div').show();
        } else {
            $('#max_carry_forward_div').hide();
        }
    }).trigger('change');
</script>
@stop
