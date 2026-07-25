@extends('adminlte::page')

@section('title', 'Stock Adjustments')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'adjustments'])
@include('school.partials._alerts')

<div class="row">
    {{-- ── New adjustment ── --}}
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-sliders-h"></i> New Adjustment</h5>
            </div>
            <form action="{{ route('school.inventory.adjustments.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="inventory_item_id">Item <span class="text-danger">*</span></label>
                        <select name="inventory_item_id" id="inventory_item_id"
                                class="form-control @error('inventory_item_id') is-invalid @enderror" required>
                            <option value="">-- Select Item --</option>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" data-stock="{{ $item->stock_quantity }}" data-unit="{{ $item->unit }}"
                                        {{ old('inventory_item_id') == $item->id ? 'selected' : '' }}>
                                    {{ $item->name }} (Stock: {{ $item->stock_quantity }} {{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('inventory_item_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="form-text text-muted" id="adj-stock-hint"></small>
                    </div>

                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="direction">Direction <span class="text-danger">*</span></label>
                            <select name="direction" id="direction" class="form-control @error('direction') is-invalid @enderror" required>
                                <option value="add" {{ old('direction') == 'add' ? 'selected' : '' }}>Add (+)</option>
                                <option value="deduct" {{ old('direction', 'deduct') == 'deduct' ? 'selected' : '' }}>Deduct (&minus;)</option>
                            </select>
                            @error('direction')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-6 form-group">
                            <label for="quantity">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="quantity" min="1"
                                   class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                            @error('quantity')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reason">Reason <span class="text-danger">*</span></label>
                        <select name="reason" id="reason" class="form-control @error('reason') is-invalid @enderror" required>
                            <option value="">-- Select Reason --</option>
                            @foreach($reasons as $reason)
                                <option value="{{ $reason }}" {{ old('reason') == $reason ? 'selected' : '' }}>
                                    {{ ucwords(str_replace('_', ' ', $reason)) }}
                                </option>
                            @endforeach
                        </select>
                        @error('reason')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group mb-0">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control @error('notes') is-invalid @enderror"
                                  placeholder="What happened? This is the audit trail.">{{ old('notes') }}</textarea>
                        @error('notes')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-check mr-1"></i> Record Adjustment</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── History ── --}}
    <div class="col-lg-8 mb-3">
        <table id="adjustments-table" class="table tpl-table" style="width:100%">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-center">Change</th>
                    <th>Reason</th>
                    <th>By</th>
                    <th>Date</th>
                    <th>Notes</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($adjustments as $adj)
                <tr>
                    <td class="adj-item">{{ $adj->item?->name ?? 'Deleted item' }}</td>
                    <td class="text-center" data-order="{{ $adj->quantity_change }}">
                        <span class="tpl-chip {{ $adj->quantity_change >= 0 ? 'is-green' : 'is-red' }}">
                            {{ $adj->quantity_change >= 0 ? '+' : '' }}{{ $adj->quantity_change }}
                        </span>
                    </td>
                    <td>{{ ucwords(str_replace('_', ' ', $adj->reason)) }}</td>
                    <td>{{ $adj->adjustedBy?->name ?? '—' }}</td>
                    {{-- data-order keeps the date column sorting chronologically. --}}
                    <td class="text-nowrap" data-order="{{ $adj->created_at->timestamp }}">{{ $adj->created_at->format('d M, Y') }}</td>
                    <td class="adj-notes">{{ $adj->notes ?: '—' }}</td>
                    <td class="text-right text-nowrap">
                        <form action="{{ route('school.inventory.adjustments.destroy', $adj) }}" method="POST" class="d-inline m-0"
                              onsubmit="return confirm('Reverse and delete this adjustment? Stock will be restored.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Reverse this adjustment">
                                <i class="fas fa-undo"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($adjustments->isEmpty())
            <div class="tpl-card no-hover mt-3">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-sliders-h"></i></div>
                    <div class="tpl-empty-title">No adjustments recorded</div>
                    <div class="tpl-empty-sub">Corrections, damage and stock-count fixes will be listed here.</div>
                </div>
            </div>
        @endif
    </div>
</div>
@stop

@section('css')
<style>
    .adj-item { font-weight: 600; color: var(--tpl-text); }
    .adj-notes { font-size: 12.5px; color: var(--tpl-text-3); }
</style>
@stop

@section('js')
<script>
$(function () {
    tplDataTable('#adjustments-table', {
        tplTitle: '<i class="fas fa-history"></i> Adjustment History',
        tplView: { key: 'school-inventory-adjustments' },
        columnDefs: [
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[4, 'desc']],
        language: { searchPlaceholder: 'Search adjustments…' }
    });

    // Echo the selected item's current stock so the quantity has context.
    var $item = $('#inventory_item_id'), $hint = $('#adj-stock-hint');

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
