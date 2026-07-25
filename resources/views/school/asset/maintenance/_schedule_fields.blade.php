{{-- Common schedule fields. $types, $frequencies, $responsibles, $vendors in scope. --}}
<div class="form-group">
    <label>Title <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" required maxlength="255" placeholder="e.g. Quarterly AC servicing">
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Type <span class="text-danger">*</span></label>
        <select name="maintenance_type" class="form-control" required>
            @foreach($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="form-group col-md-6">
        <label>Frequency <span class="text-danger">*</span></label>
        <select name="frequency" class="form-control freq-select" required>
            @foreach($frequencies as $k => $label)<option value="{{ $k }}" {{ $k === 'monthly' ? 'selected' : '' }}>{{ $label }}</option>@endforeach
        </select>
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-6 interval-wrap" style="display:none;">
        <label>Interval (days)</label>
        <input type="number" name="interval_days" class="form-control" min="1" max="3650">
    </div>
    <div class="form-group col-md-6">
        <label>Next Due Date <span class="text-danger">*</span></label>
        <input type="date" name="next_due_date" class="form-control" required value="{{ date('Y-m-d') }}">
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Assigned To</label>
        <select name="assigned_to" class="form-control">
            <option value="">— None —</option>
            @foreach($responsibles as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
    </div>
    <div class="form-group col-md-6">
        <label>Vendor</label>
        <select name="vendor_id" class="form-control">
            <option value="">— None —</option>
            @foreach($vendors as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Estimated Cost</label>
        <input type="number" step="0.01" min="0" name="estimated_cost" class="form-control">
    </div>
    <div class="form-group col-md-6">
        <label>Remind (days before)</label>
        <input type="number" name="reminder_days_before" class="form-control" min="0" max="365" value="7">
    </div>
</div>
<div class="form-group">
    <label>Notes</label>
    <textarea name="notes" class="form-control" rows="2" maxlength="1000"></textarea>
</div>
<div class="custom-control custom-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" class="custom-control-input is-active-cb" id="{{ $activeId ?? 'sched_active' }}" name="is_active" value="1" checked>
    <label class="custom-control-label" for="{{ $activeId ?? 'sched_active' }}">Active</label>
</div>
