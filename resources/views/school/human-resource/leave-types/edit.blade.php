@extends('adminlte::page')
@section('title', 'Edit Leave Type')
@section('content_header')@stop
@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'leave-types'])
    @include('school.partials._alerts')

    <div class="row">
        <div class="col-lg-8">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-list-ul"></i> Edit Leave Type</div>
                </div>
                <form action="{{ route('school.leave-types.update', $leaveType->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="tpl-card-body tpl-form">
                        <div class="form-group">
                            <label for="name">Leave Type Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $leaveType->name) }}" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" class="form-control" rows="3">{{ old('description', $leaveType->description) }}</textarea>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="is_paid" value="0">
                                <input type="checkbox" name="is_paid" value="1" class="custom-control-input" id="is_paid" {{ old('is_paid', $leaveType->is_paid) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_paid">Is Paid Leave?</label>
                            </div>
                            <small class="form-text text-muted">If enabled, days taken under this leave type will be counted as payable days during payroll generation.</small>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="default_yearly_quota">Default Yearly Quota (Days) <span class="text-danger">*</span></label>
                                <input type="number" name="default_yearly_quota" step="0.5" min="0" value="{{ old('default_yearly_quota', $leaveType->default_yearly_quota) }}" class="form-control" required>
                                <small class="form-text text-muted">Initial annual quota (supports half days, e.g. 12.5)</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="accrual_frequency">Accrual Frequency <span class="text-danger">*</span></label>
                                <select name="accrual_frequency" class="form-control" required>
                                    <option value="accrued_fully" {{ old('accrual_frequency', $leaveType->accrual_frequency) === 'accrued_fully' ? 'selected' : '' }}>Accrued Fully (Granted at Start of Year)</option>
                                    <option value="accrued_monthly_pro_rata" {{ old('accrual_frequency', $leaveType->accrual_frequency) === 'accrued_monthly_pro_rata' ? 'selected' : '' }}>Accrued Monthly Pro-Rata (e.g. 1/12th per Month)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-6">
                                <div class="custom-control custom-switch mt-4">
                                    <input type="hidden" name="enable_carry_forward" value="0">
                                    <input type="checkbox" name="enable_carry_forward" value="1" class="custom-control-input" id="enable_carry_forward" {{ old('enable_carry_forward', $leaveType->enable_carry_forward) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="enable_carry_forward">Enable Carry-Forward?</label>
                                </div>
                                <small class="form-text text-muted">If enabled, unused days carry over to the next academic/calendar year.</small>
                            </div>
                            <div class="form-group col-md-6" id="max_carry_forward_div" style="display:none;">
                                <label for="max_carry_forward_days">Maximum Carry-Forward Days</label>
                                <input type="number" name="max_carry_forward_days" step="0.5" min="0" value="{{ old('max_carry_forward_days', $leaveType->max_carry_forward_days) }}" class="form-control" placeholder="Leave blank for unlimited">
                                <small class="form-text text-muted">Cap on maximum days carried forward.</small>
                            </div>
                        </div>
                    </div>
                    <div class="tpl-card-foot">
                        <a href="{{ route('school.leave-types.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-lightbulb"></i> Tips</div>
                    <ul class="tpl-tips">
                        <li><strong>Changing the quota</strong> affects future balance calculations; already-approved leaves are not recalculated.</li>
                        <li><strong>Switching Paid → Unpaid</strong> changes how future payrolls count these days — existing payrolls stay untouched.</li>
                        <li><strong>Carry-forward cap:</strong> leave the max blank for unlimited, or set a cap like 5 to limit rollover.</li>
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
