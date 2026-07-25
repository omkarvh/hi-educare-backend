@php $edit = $edit ?? false; @endphp
<div class="form-group">
    <label>Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" required maxlength="255" value="{{ old('name') }}">
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Code</label>
        <input type="text" name="code" class="form-control" maxlength="50" value="{{ old('code') }}" placeholder="e.g. IT-LAP">
    </div>
    <div class="form-group col-md-6">
        <label>Default Depreciation Method <span class="text-danger">*</span></label>
        <select name="default_depreciation_method" class="form-control" required>
            @foreach(config('asset.depreciation_methods') as $k => $label)
                <option value="{{ $k }}" {{ $k === 'straight_line' ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-4">
        <label>Useful Life (months)</label>
        <input type="number" name="default_useful_life_months" class="form-control" min="1" max="1200" value="{{ old('default_useful_life_months') }}">
    </div>
    <div class="form-group col-md-4">
        <label>Salvage Value (%)</label>
        <input type="number" step="0.01" name="default_salvage_value_pct" class="form-control" min="0" max="100" value="{{ old('default_salvage_value_pct') }}">
    </div>
    <div class="form-group col-md-4">
        <label>Depreciation Rate (%/yr)</label>
        <input type="number" step="0.0001" name="default_depreciation_rate" class="form-control" min="0" max="100" value="{{ old('default_depreciation_rate') }}">
    </div>
</div>
<div class="form-group">
    <label>Description</label>
    <textarea name="description" class="form-control" rows="2" maxlength="1000">{{ old('description') }}</textarea>
</div>
<div class="custom-control custom-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" class="custom-control-input" id="is_active_{{ $edit ? 'edit' : 'add' }}" name="is_active" value="1" {{ $edit ? '' : 'checked' }}>
    <label class="custom-control-label" for="is_active_{{ $edit ? 'edit' : 'add' }}">Active</label>
</div>
