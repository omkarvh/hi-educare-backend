@php
    $item = $item ?? null;
    $currentUnit = old('unit', $item->unit ?? 'pcs');
    $unitIsCustom = $currentUnit !== '__other__' && !array_key_exists($currentUnit, $units);
    $currency = school_currency_symbol(Auth::user()->school ?? null);
@endphp

<div class="row">
    <div class="col-lg-8">
        {{-- ── Item details ── --}}
        <div class="tpl-card no-hover tpl-form mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-box"></i> Item Details</h5>
            </div>
            <div class="tpl-card-body">
                <div class="form-group">
                    <label for="name">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $item->name ?? '') }}" required>
                    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="inventory_item_category_id">Category</label>
                        <select name="inventory_item_category_id" id="inventory_item_category_id"
                                class="form-control @error('inventory_item_category_id') is-invalid @enderror">
                            <option value="">-- Select --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('inventory_item_category_id', $item->inventory_item_category_id ?? '') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('inventory_item_category_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="item_type">Item Type <span class="text-danger">*</span></label>
                        <select name="item_type" id="item_type" class="form-control @error('item_type') is-invalid @enderror" required>
                            <option value="consumable" {{ old('item_type', $item->item_type ?? 'consumable') == 'consumable' ? 'selected' : '' }}>Consumable</option>
                            <option value="saleable" {{ old('item_type', $item->item_type ?? '') == 'saleable' ? 'selected' : '' }}>Saleable</option>
                        </select>
                        @error('item_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="sku">SKU <span class="text-muted">(auto if blank)</span></label>
                        <input type="text" name="sku" id="sku" class="form-control @error('sku') is-invalid @enderror"
                               value="{{ old('sku', $item->sku ?? '') }}">
                        @error('sku')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="barcode">Barcode</label>
                        <input type="text" name="barcode" id="barcode" class="form-control @error('barcode') is-invalid @enderror"
                               value="{{ old('barcode', $item->barcode ?? '') }}">
                        @error('barcode')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="location">Storage Location</label>
                        <input type="text" name="location" id="location" class="form-control @error('location') is-invalid @enderror"
                               value="{{ old('location', $item->location ?? '') }}" placeholder="e.g. Store Room A / Shelf 3">
                        @error('location')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description ?? '') }}</textarea>
                    @error('description')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>

        {{-- ── Stock & pricing ── --}}
        <div class="tpl-card no-hover tpl-form mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-warehouse"></i> Stock &amp; Pricing</h5>
                @if($item && $item->is_low_stock)
                    <span class="tpl-chip is-amber">Low stock</span>
                @endif
            </div>
            <div class="tpl-card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="unit-select">Unit <span class="text-danger">*</span></label>
                        <select name="unit" id="unit-select" class="form-control @error('unit') is-invalid @enderror" required>
                            @foreach($units as $key => $label)
                                <option value="{{ $key }}" {{ $currentUnit == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                            <option value="__other__" {{ ($unitIsCustom || $currentUnit == '__other__') ? 'selected' : '' }}>Other…</option>
                        </select>
                        @error('unit')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group" id="unit-other-wrap" style="{{ $unitIsCustom ? '' : 'display:none;' }}">
                        <label for="unit-other">Custom Unit</label>
                        <input type="text" name="unit_other" id="unit-other" class="form-control"
                               value="{{ old('unit_other', $unitIsCustom ? $currentUnit : '') }}" placeholder="e.g. carton">
                    </div>
                    @if(!$item)
                        <div class="col-md-4 form-group">
                            <label for="stock_quantity">Opening Stock</label>
                            <input type="number" name="stock_quantity" id="stock_quantity" min="0"
                                   class="form-control @error('stock_quantity') is-invalid @enderror" value="{{ old('stock_quantity', 0) }}">
                            @error('stock_quantity')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    @else
                        <div class="col-md-4 form-group">
                            <label>Current Stock</label>
                            <input type="text" class="form-control" value="{{ $item->stock_quantity }} {{ $item->unit }}" readonly>
                            <small class="form-text text-muted">Use Add Stock / Adjustments to change.</small>
                        </div>
                    @endif
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="minimum_stock_level">Minimum Stock Level</label>
                        <input type="number" name="minimum_stock_level" id="minimum_stock_level" min="0"
                               class="form-control @error('minimum_stock_level') is-invalid @enderror"
                               value="{{ old('minimum_stock_level', $item->minimum_stock_level ?? 0) }}">
                        <small class="form-text text-muted">Triggers low-stock alerts (0 = off).</small>
                        @error('minimum_stock_level')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="unit_price">Purchase Price</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" step="0.01" min="0" name="unit_price" id="unit_price"
                                   class="form-control @error('unit_price') is-invalid @enderror"
                                   value="{{ old('unit_price', $item->unit_price ?? '') }}">
                            @error('unit_price')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="selling_price">Selling Price</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                            <input type="number" step="0.01" min="0" name="selling_price" id="selling_price"
                                   class="form-control @error('selling_price') is-invalid @enderror"
                                   value="{{ old('selling_price', $item->selling_price ?? '') }}">
                            @error('selling_price')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <small class="form-text text-muted">For saleable items.</small>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="expiry_date">Expiry Date</label>
                    <input type="date" name="expiry_date" id="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror"
                           value="{{ old('expiry_date', optional($item->expiry_date ?? null)->format('Y-m-d')) }}">
                    <small class="form-text text-muted">For perishables / medicines.</small>
                    @error('expiry_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- ── Image & status ── --}}
    <div class="col-lg-4">
        <div class="tpl-card no-hover tpl-form mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-image"></i> Image &amp; Status</h5>
            </div>
            <div class="tpl-card-body">
                @if($item && $item->image_url)
                    <img src="{{ $item->image_url }}" alt="" class="inv-form-preview mb-3">
                @endif
                <div class="form-group">
                    <label for="image">Item Image</label>
                    <input type="file" name="image" id="image" accept="image/*" class="form-control-file @error('image') is-invalid @enderror">
                    <small class="form-text text-muted">JPG/PNG/WEBP, max 2MB.</small>
                    @error('image')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                </div>
                <div class="form-group mb-0">
                    <label>Status</label>
                    <div class="d-flex align-items-center" style="gap:10px;">
                        <input type="hidden" name="is_active" value="0">
                        {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                        <label class="tpl-switch mb-0">
                            <input type="checkbox" id="is_active" name="is_active" value="1"
                                   {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }}>
                            <span class="slider"></span>
                        </label>
                        <label for="is_active" class="mb-0 font-weight-normal" style="cursor:pointer;">
                            Active &mdash; available for issue and sale
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Tips</div>
                <ul class="tpl-tips">
                    <li><strong>Consumable vs saleable</strong> &mdash; saleable items can be sold through Point of Sale and need a selling price.</li>
                    <li><strong>SKU</strong> is generated automatically if you leave it blank.</li>
                    <li><strong>Minimum stock level</strong> drives the &ldquo;Low&rdquo; flag on the items list; set 0 to switch alerts off.</li>
                    @if($item)
                        <li><strong>Stock</strong> is not edited here &mdash; use Add Stock or Adjustments so the movement is recorded.</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="tpl-card no-hover mb-4">
    <div class="tpl-card-foot">
        <a href="{{ route('school.inventory.items.index') }}" class="btn tpl-btn-ghost">Cancel</a>
        <button type="submit" class="btn tpl-btn-primary">
            <i class="fas fa-save mr-1"></i> {{ $item ? 'Update Item' : 'Save Item' }}
        </button>
    </div>
</div>

@section('css')
<style>
    .inv-form-preview {
        max-height: 160px;
        max-width: 100%;
        border-radius: var(--tpl-radius-sm);
        border: 1px solid var(--tpl-border);
    }
</style>
@append
