@extends('adminlte::page')
@section('title', 'Fees Discounts')
@section('plugins.Datatables', true)
@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'fee-discounts'])
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('school.fee-discounts.create') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add New Discount
            </a>
        </div>

        <table id="fees-discount" class="table tpl-table" style="width:100%">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Type</th>
                    <th>Amount / Percentage</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($discounts as $discount)
                <tr>
                    <td class="tpl-td-num">{{ $loop->iteration }}</td>
                    <td class="acc-name">{{ $discount->name }}</td>
                    <td>
                        @if($discount->discount_code)
                            <span class="tpl-chip is-muted">{{ $discount->discount_code }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="tpl-chip {{ $discount->type == 'percentage' ? 'is-blue' : 'is-green' }}">{{ ucfirst($discount->type) }}</span>
                    </td>
                    <td class="acc-amount">{{ $discount->amount }}{{ $discount->type == 'percentage' ? '%' : '' }}</td>
                    <td class="text-right text-nowrap">
                        <a href="{{ route('school.fee-discounts.edit', $discount->id) }}" class="tpl-icon-btn" title="Edit discount">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('school.fee-discounts.destroy', $discount->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to permanently delete this discount?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete discount">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-percent"></i></div>
                            <div class="tpl-empty-title">No discounts yet</div>
                            <div class="tpl-empty-sub">Create a discount rule to get started.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> How Fee Discounts work</div>
                <ul class="tpl-tips">
                    <li><strong>Create the rule</strong> — define the discount here, e.g. a "Sibling Discount" of 10% or a "Staff Concession" of {{ platform_currency_symbol() }}500 fixed.</li>
                    <li><strong>Assign it</strong> — go to <strong>Assign Fees</strong> and link this discount code to specific students.</li>
                    <li><strong>Auto calculation</strong> — when you collect fees, the system deducts it from the total bill automatically.</li>
                </ul>
                <div class="tpl-banner is-warning mt-2">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Percentage (%)</strong> discounts scale with the total fee, while <strong>Fixed</strong> discounts deduct an exact flat amount regardless of fee size.
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }
    .acc-amount { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#fees-discount', {
            tplTitle: '<i class="fas fa-percent"></i> Fees Discounts',
            tplView: { key: 'school-fee-discounts' },
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: -1, orderable: false, searchable: false }
            ],
            order: [[1, 'asc']],
            language: { searchPlaceholder: 'Search discounts…' }
        });
    });
</script>
@stop
