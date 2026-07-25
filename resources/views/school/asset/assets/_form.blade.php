@php
    $asset = $asset ?? null;
    $val = fn ($field, $default = '') => old($field, $asset->{$field} ?? $default);
    $dateVal = fn ($field) => old($field, optional($asset->{$field} ?? null)->format('Y-m-d') ?? '');
@endphp

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
    {{-- Identity --}}
    <div class="col-lg-6">
        <div class="card card-outline card-indigo">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-cube mr-1"></i> Identity</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label>Asset Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required maxlength="255" value="{{ $val('name') }}">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Asset Tag</label>
                        <input type="text" name="asset_tag" class="form-control" maxlength="100" value="{{ $val('asset_tag') }}" placeholder="Auto-generated if blank">
                        <small class="text-muted">Leave blank to auto-generate (e.g. {{ config('asset.tag_prefix') }}-00001).</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Category</label>
                        <select name="asset_category_id" class="form-control">
                            <option value="">— None —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string)$val('asset_category_id') === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Brand</label>
                        <input type="text" name="brand" class="form-control" value="{{ $val('brand') }}"></div>
                    <div class="form-group col-md-6"><label>Model Number</label>
                        <input type="text" name="model_number" class="form-control" value="{{ $val('model_number') }}"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Serial Number</label>
                        <input type="text" name="serial_number" class="form-control" value="{{ $val('serial_number') }}"></div>
                    <div class="form-group col-md-6"><label>Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" required value="{{ $val('quantity', 1) }}"></div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="2" maxlength="2000">{{ $val('description') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Classification & status --}}
    <div class="col-lg-6">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Status & Location</h3></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            @foreach($statuses as $k => $label)
                                <option value="{{ $k }}" {{ $val('status', 'in_store') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Condition <span class="text-danger">*</span></label>
                        <select name="condition" class="form-control" required>
                            @foreach($conditions as $k => $label)
                                <option value="{{ $k }}" {{ $val('condition', 'new') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Physical Location</label>
                    <input type="text" name="location" class="form-control" value="{{ $val('location') }}" placeholder="e.g. Block A · Lab 2 · Shelf 3">
                </div>
                <hr>
                <h6 class="text-muted"><i class="fas fa-shopping-cart mr-1"></i> Acquisition</h6>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Supplier</label>
                        <select name="supplier_id" class="form-control">
                            <option value="">— None —</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ (string)$val('supplier_id') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Funding Source</label>
                        <select name="funding_source" class="form-control">
                            <option value="">— Not specified —</option>
                            @foreach($fundingTypes as $k => $label)
                                <option value="{{ $k }}" {{ $val('funding_source') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label>Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ $dateVal('purchase_date') }}"></div>
                    <div class="form-group col-md-4"><label>Purchase Cost</label>
                        <input type="number" step="0.01" min="0" name="purchase_cost" class="form-control" value="{{ $val('purchase_cost', 0) }}"></div>
                    <div class="form-group col-md-4"><label>Invoice No.</label>
                        <input type="text" name="invoice_number" class="form-control" value="{{ $val('invoice_number') }}"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Depreciation --}}
    <div class="col-lg-6">
        <div class="card card-outline card-teal">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-line mr-1"></i> Depreciation</h3></div>
            <div class="card-body">
                <p class="text-muted small mb-2">Leave blank to inherit the category defaults. The depreciation engine runs in a later phase; values here configure it.</p>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Method</label>
                        <select name="depreciation_method" class="form-control">
                            @foreach($methods as $k => $label)
                                <option value="{{ $k }}" {{ $val('depreciation_method', 'none') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6"><label>Start Date</label>
                        <input type="date" name="depreciation_start_date" class="form-control" value="{{ $dateVal('depreciation_start_date') }}"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label>Useful Life (mo)</label>
                        <input type="number" name="useful_life_months" class="form-control" min="1" max="1200" value="{{ $val('useful_life_months') }}"></div>
                    <div class="form-group col-md-4"><label>Salvage Value</label>
                        <input type="number" step="0.01" min="0" name="salvage_value" class="form-control" value="{{ $val('salvage_value', 0) }}"></div>
                    <div class="form-group col-md-4"><label>Rate (%/yr)</label>
                        <input type="number" step="0.0001" min="0" max="100" name="depreciation_rate" class="form-control" value="{{ $val('depreciation_rate') }}"></div>
                </div>
                <div class="form-group">
                    <label>Opening Book Value <small class="text-muted">(for mid-life assets)</small></label>
                    <input type="number" step="0.01" min="0" name="opening_book_value" class="form-control" value="{{ $val('opening_book_value') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- Warranty / insurance / media --}}
    <div class="col-lg-6">
        <div class="card card-outline card-warning">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-shield-alt mr-1"></i> Warranty, Insurance & Media</h3></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Warranty Provider</label>
                        <input type="text" name="warranty_provider" class="form-control" value="{{ $val('warranty_provider') }}"></div>
                    <div class="form-group col-md-6"><label>Warranty Expiry</label>
                        <input type="date" name="warranty_expiry_date" class="form-control" value="{{ $dateVal('warranty_expiry_date') }}"></div>
                </div>
                <div class="custom-control custom-switch mb-2">
                    <input type="hidden" name="is_insured" value="0">
                    <input type="checkbox" class="custom-control-input" id="is_insured" name="is_insured" value="1" {{ $val('is_insured') ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_insured">This asset is insured</label>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Insurance Provider</label>
                        <input type="text" name="insurance_provider" class="form-control" value="{{ $val('insurance_provider') }}"></div>
                    <div class="form-group col-md-6"><label>Policy Number</label>
                        <input type="text" name="insurance_policy_number" class="form-control" value="{{ $val('insurance_policy_number') }}"></div>
                </div>
                <div class="form-group"><label>Insurance Expiry</label>
                    <input type="date" name="insurance_expiry_date" class="form-control" value="{{ $dateVal('insurance_expiry_date') }}"></div>
                <hr>
                <div class="form-row">
                    <div class="form-group col-md-4"><label>Photo</label>
                        <input type="file" name="image" class="form-control-file" accept="image/*">
                        @if($asset && $asset->image_url)<a href="{{ $asset->image_url }}" target="_blank" class="small">current</a>@endif
                    </div>
                    <div class="form-group col-md-4"><label>Warranty Doc</label>
                        <input type="file" name="warranty_document" class="form-control-file">
                        @if($asset && $asset->warranty_document)<span class="small text-success">on file</span>@endif
                    </div>
                    <div class="form-group col-md-4"><label>Purchase Doc</label>
                        <input type="file" name="purchase_document" class="form-control-file">
                        @if($asset && $asset->purchase_document)<span class="small text-success">on file</span>@endif
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="2" maxlength="2000">{{ $val('notes') }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
