@extends('adminlte::page')
@section('title', 'Add Stock to Inventory')
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'stock'])
@include('school.partials._alerts')

@php $currency = school_currency_symbol(Auth::user()->school ?? null); @endphp

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-plus-square"></i> Add Stock</h5>
            </div>
            <form action="{{ route('school.inventory.stock.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="inventory_item_id">Item <span class="text-danger">*</span></label>
                        <select name="inventory_item_id" id="inventory_item_id"
                                class="form-control @error('inventory_item_id') is-invalid @enderror" required>
                            <option value="">-- Select Item --</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" data-unit="{{ $item->unit }}" data-stock="{{ $item->stock_quantity }}"
                                        {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                                    {{ $item->name }} (Available: {{ $item->stock_quantity }} {{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('inventory_item_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="form-text text-muted" id="item-stock-hint"></small>
                    </div>

                    <div class="form-group">
                        <label for="inventory_supplier_id">Supplier</label>
                        <select name="inventory_supplier_id" id="inventory_supplier_id"
                                class="form-control @error('inventory_supplier_id') is-invalid @enderror">
                            <option value="">-- Select Supplier --</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('inventory_supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('inventory_supplier_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="quantity">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="quantity" min="1"
                                   class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                            @error('quantity')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="date">Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror"
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                            @error('date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="cost">Cost (Total)</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">{{ $currency }}</span></div>
                                <input type="number" step="0.01" min="0" name="cost" id="cost"
                                       class="form-control @error('cost') is-invalid @enderror" value="{{ old('cost') }}">
                                @error('cost')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <small class="form-text text-muted">Total for the whole quantity, not per unit.</small>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" rows="3"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Invoice number, batch, or any note about this delivery">{{ old('description') }}</textarea>
                        @error('description')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.inventory.items.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add Stock</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About adding stock</div>
                <ul class="tpl-tips">
                    <li><strong>Adds to</strong> the item&rsquo;s current quantity &mdash; it does not replace it.</li>
                    <li><strong>To correct a mistake</strong>, use Adjustments rather than adding a negative amount here.</li>
                    <li><strong>Cost</strong> is the total paid for this delivery, so it can be reconciled against the supplier invoice.</li>
                    <li><strong>Supplier</strong> is optional, but recording it keeps the purchase history usable.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(function () {
    // Echo the selected item's current stock so the entered quantity has context.
    var $item = $('#inventory_item_id'), $hint = $('#item-stock-hint');

    function showStock() {
        var opt = $item.find('option:selected');
        var stock = opt.data('stock');
        if (stock === undefined || opt.val() === '') { $hint.text(''); return; }
        $hint.text('Current stock: ' + stock + ' ' + (opt.data('unit') || ''));
    }

    $item.on('change', showStock);
    showStock();
});
</script>
@stop
