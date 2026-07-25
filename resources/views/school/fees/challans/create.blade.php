@extends('adminlte::page')
@section('title', 'Generate Fee Challan')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i>Generate Fee Challan</h3>
    <small class="text-muted">Issue a demand slip to a student's guardian</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Step 1: Search Student --}}
<div class="tpl-card no-hover tpl-form mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-search"></i> Step 1: Select Student</h5>
    </div>
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('school.fee-challans.create') }}" class="row align-items-end">
            <div class="col-md-5 form-group mb-0">
                <label>Search Student</label>
                <input type="text" id="student-search-input" class="form-control" placeholder="Type admission no or name…" autocomplete="off">
                <input type="hidden" name="student_id" id="student-id-hidden">
            </div>
            <div class="col-md-3 form-group mb-0">
                <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-search mr-1"></i> Load Dues</button>
            </div>
        </form>
        {{-- Autocomplete results --}}
        <div id="student-suggestions" class="list-group position-absolute" style="z-index:1050; display:none; max-height:250px; overflow-y:auto;"></div>
    </div>
</div>

@if($student)
{{-- Student Info --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-user-graduate"></i> {{ $student->full_name }} ({{ $student->admission_no }})</h5>
        <span class="tpl-chip is-blue">
            {{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} ({{ $student->currentSession?->section?->name ?? 'N/A' }})
        </span>
    </div>
    <div class="tpl-card-body">
        <div class="row">
            <div class="col-md-4"><strong>Father/Guardian:</strong> {{ $student->father_name ?? $student->guardian_name ?? 'N/A' }}</div>
            <div class="col-md-4"><strong>Phone:</strong> {{ $student->father_phone ?? $student->guardian_phone ?? 'N/A' }}</div>
            <div class="col-md-4"><strong>Wallet Balance:</strong> {{ config('school.currency_symbol') }}{{ number_format($student->wallet_balance ?? 0, 2) }}</div>
        </div>
    </div>
</div>

{{-- Step 2: Create Challan Form --}}
<form method="POST" action="{{ route('school.fee-challans.store') }}" id="challan-form">
    @csrf
    <input type="hidden" name="student_id" value="{{ $student->id }}">

    <div class="tpl-card no-hover tpl-form">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-file-alt"></i> Step 2: Configure Challan</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Challan Type <span class="text-danger">*</span></label>
                    <select name="challan_type" id="challan-type" class="form-control" required>
                        <option value="fee_payment" selected>Fee Payment (Against Dues)</option>
                        <option value="wallet_topup">Wallet Top-up (Advance Deposit)</option>
                        <option value="miscellaneous">Miscellaneous Collection</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Pay Before (Due Date) <span class="text-danger">*</span></label>
                    <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(15)->format('Y-m-d') }}" required min="{{ now()->format('Y-m-d') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Notes (Optional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Any special instructions…">
                </div>
            </div>

            {{-- Fee Payment Section --}}
            <div id="section-fee-payment">
                <hr>
                <h5 class="mb-3"><i class="fas fa-list mr-1"></i>Select Fee Items to Include in Challan</h5>
                @if($student->studentFees->count() > 0)
                    @foreach($student->studentFees as $studentFee)
                        @if($studentFee->items->where('status', '!=', 'paid')->count() > 0)
                        <div class="tpl-card no-hover mb-2">
                            <div class="tpl-card-head">
                                <h6 class="tpl-card-title mb-0">
                                    <i class="fas fa-folder-open"></i> {{ $studentFee->feeGroup->name ?? 'Unknown Group' }}
                                </h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table tpl-table mb-0">
                                    <thead>
                                        <tr>
                                            <th width="40"><input type="checkbox" class="group-check" data-group="{{ $studentFee->id }}"></th>
                                            <th>Fee Type</th>
                                            <th>Due Date</th>
                                            <th class="text-right">Total</th>
                                            <th class="text-right">Paid</th>
                                            <th class="text-right">Discount</th>
                                            <th class="text-right">Balance</th>
                                            <th class="text-right" width="140">Challan Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($studentFee->items->where('status', '!=', 'paid') as $item)
                                        @php
                                            $balance = $item->amount - ($item->paid_amount + $item->discount_amount);
                                        @endphp
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="item-check" data-group="{{ $studentFee->id }}" data-item-id="{{ $item->id }}" data-balance="{{ $balance }}">
                                            </td>
                                            <td>{{ $item->feeType->name ?? 'Unknown' }}</td>
                                            <td class="text-nowrap">{{ $item->due_date ? $item->due_date->format('d M, Y') : 'N/A' }}</td>
                                            <td class="text-right text-nowrap">{{ number_format($item->amount, 2) }}</td>
                                            <td class="text-right text-nowrap">{{ number_format($item->paid_amount, 2) }}</td>
                                            <td class="text-right text-nowrap">{{ number_format($item->discount_amount, 2) }}</td>
                                            <td class="text-right text-nowrap font-weight-bold" style="color: var(--tpl-red);">{{ number_format($balance, 2) }}</td>
                                            <td class="text-right">
                                                <input type="hidden" name="items[{{ $item->id }}][student_fee_item_id]" value="{{ $item->id }}" disabled>
                                                <input type="hidden" name="items[{{ $item->id }}][description]" value="{{ ($item->feeType->name ?? 'Fee') . ($item->due_date ? ' (' . $item->due_date->format('M Y') . ')' : '') }}" disabled>
                                                <input type="number" name="items[{{ $item->id }}][amount]" class="form-control form-control-sm text-right item-amount"
                                                       step="0.01" min="0" max="{{ $balance }}" value="{{ number_format($balance, 2, '.', '') }}" disabled style="width:120px;">
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    @endforeach
                @else
                    <div class="tpl-banner">
                        <i class="fas fa-info-circle"></i> No pending fee items found for this student.
                    </div>
                @endif

                {{-- Total Strip --}}
                <div class="tpl-banner d-flex justify-content-between align-items-center mt-2">
                    <span class="font-weight-bold">Total Challan Amount:</span>
                    <span class="h4 mb-0" style="color: var(--tpl-primary);" id="challan-total">{{ config('school.currency_symbol') }}0.00</span>
                </div>
            </div>

            {{-- Wallet Top-up Section --}}
            <div id="section-wallet-topup" style="display:none;">
                <hr>
                <h5 class="mb-3"><i class="fas fa-wallet mr-1"></i>Wallet Top-up Details</h5>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Top-up Amount <span class="text-danger">*</span></label>
                        <input type="number" name="topup_amount" class="form-control" step="0.01" min="0.01" placeholder="Enter amount…">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <input type="text" name="topup_description" class="form-control" value="Wallet Top-up (Advance Deposit)">
                    </div>
                </div>
            </div>

            {{-- Miscellaneous Section --}}
            <div id="section-miscellaneous" style="display:none;">
                <hr>
                <h5 class="mb-3"><i class="fas fa-clipboard-list mr-1"></i>Miscellaneous Collection Details</h5>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Amount <span class="text-danger">*</span></label>
                        <input type="number" name="misc_amount" class="form-control" step="0.01" min="0.01" placeholder="Enter amount…">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Description <span class="text-danger">*</span></label>
                        <input type="text" name="misc_description" class="form-control" placeholder="e.g. Event contribution, Extra uniform…">
                    </div>
                </div>
            </div>
        </div>

        <div class="tpl-card-foot">
            <a href="{{ route('school.fee-challans.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i>Back</a>
            <button type="submit" name="action" value="save" class="btn btn-success"><i class="fas fa-save mr-1"></i>Save Challan</button>
            <button type="submit" name="action" value="save_print" class="btn tpl-btn-primary"><i class="fas fa-print mr-1"></i>Save &amp; Print</button>
        </div>
    </div>
</form>
@else
<div class="tpl-card no-hover">
    <div class="tpl-empty">
        <div class="tpl-empty-ico"><i class="fas fa-search"></i></div>
        <div class="tpl-empty-title">Search for a student above</div>
        <div class="tpl-empty-sub">Load a student's dues to generate a Fee Challan.</div>
    </div>
</div>
@endif
@stop

@section('js')
<script>
$(document).ready(function() {
    // --- Student Search Autocomplete ---
    let searchTimer;
    $('#student-search-input').on('input', function() {
        clearTimeout(searchTimer);
        let q = $(this).val();
        if (q.length < 2) { $('#student-suggestions').hide(); return; }
        searchTimer = setTimeout(function() {
            $.get('{{ route("school.collect-fees.rapid.student-suggestions") }}', { q: q }, function(data) {
                let list = $('#student-suggestions');
                list.empty();
                if (data.length === 0) { list.append('<div class="list-group-item text-muted">No students found</div>'); }
                data.forEach(function(s) {
                    list.append('<a href="#" class="list-group-item list-group-item-action" data-id="'+s.id+'">' +
                        '<strong>'+s.text+'</strong><br><small class="text-muted">'+s.subtext+'</small></a>');
                });
                list.show();
            });
        }, 300);
    });

    $(document).on('click', '#student-suggestions a', function(e) {
        e.preventDefault();
        $('#student-id-hidden').val($(this).data('id'));
        $('#student-search-input').val($(this).find('strong').text());
        $('#student-suggestions').hide();
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#student-suggestions, #student-search-input').length) {
            $('#student-suggestions').hide();
        }
    });

    // --- Challan Type Toggle ---
    $('#challan-type').change(function() {
        let type = $(this).val();
        $('#section-fee-payment, #section-wallet-topup, #section-miscellaneous').hide();
        $('#section-' + type.replaceAll('_', '-')).show();
    });

    // --- Checkbox Logic for Fee Items ---
    $('.item-check').change(function() {
        let row = $(this).closest('tr');
        let inputs = row.find('input[name^="items"]');
        if ($(this).is(':checked')) {
            inputs.prop('disabled', false);
        } else {
            inputs.prop('disabled', true);
        }
        recalcTotal();
    });

    // Group select-all checkbox
    $('.group-check').change(function() {
        let groupId = $(this).data('group');
        let checked = $(this).is(':checked');
        $('.item-check[data-group="'+groupId+'"]').prop('checked', checked).trigger('change');
    });

    // Amount change
    $(document).on('input', '.item-amount', function() {
        let max = parseFloat($(this).attr('max'));
        let val = parseFloat($(this).val());
        if (val > max) $(this).val(max.toFixed(2));
        if (val < 0) $(this).val('0.00');
        recalcTotal();
    });

    function recalcTotal() {
        let total = 0;
        $('.item-check:checked').each(function() {
            let row = $(this).closest('tr');
            let amt = parseFloat(row.find('.item-amount').val()) || 0;
            total += amt;
        });
        let symbol = '{{ config("school.currency_symbol") }}';
        $('#challan-total').text(symbol + total.toFixed(2));
    }

    // Form validation
    $('#challan-form').on('submit', function(e) {
        let type = $('#challan-type').val();
        if (type === 'fee_payment') {
            if ($('.item-check:checked').length === 0) {
                e.preventDefault();
                alert('Please select at least one fee item.');
                return false;
            }
        }
    });
});
</script>
@stop
