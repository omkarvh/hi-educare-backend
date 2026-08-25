@extends('adminlte::page')
{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)
@section('plugins.Select2', true)
@section('title', 'Collect Fees')

@push('css')
<style>
    /* ── Unified filter-row sizing ──
       The two native selects, the Select2 search box and the Filter/Clear
       buttons all share ONE height + baseline so the row reads as a single
       consistent control strip (no odd-one-out short/tall field). Change
       --ff-field-h to resize the whole row at once. */
    .tpl-filter { --ff-field-h: 42px; }

    .tpl-filter .form-control,
    .tpl-filter .custom-select,
    .tpl-filter select.form-control {
        height: var(--ff-field-h);
        padding: .375rem .75rem;
        font-size: 14px;
    }

    /* Select2 single-select rebuilt to match the native fields exactly. */
    .tpl-filter .select2-container--bootstrap4 .select2-selection--single {
        height: var(--ff-field-h);
        border-color: var(--tpl-border-strong);
        border-radius: var(--tpl-radius-sm);
    }
    .tpl-filter .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        line-height: var(--ff-field-h);
        padding-left: .75rem;
        font-size: 14px;
        color: var(--tpl-text);
    }
    .tpl-filter .select2-container--bootstrap4 .select2-selection--single .select2-selection__placeholder {
        color: var(--tpl-text-muted);
    }
    /* Span the full field height and flex-center the caret so it can't drift
       below the box when the field height changes. */
    .tpl-filter .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
        top: 0;
        height: var(--ff-field-h);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .tpl-filter .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b {
        position: static;
        margin: 0;
    }
    .tpl-filter .select2-container--bootstrap4.select2-container--focus .select2-selection,
    .tpl-filter .select2-container--bootstrap4.select2-container--open .select2-selection {
        border-color: var(--tpl-primary-border);
        box-shadow: 0 0 0 3px var(--tpl-primary-focus);
    }

    /* Filter / Clear match the field height and sit flush with the row bottom. */
    .tpl-filter .btn {
        height: var(--ff-field-h);
        display: inline-flex;
        align-items: center;
        padding: 0 20px;
        font-size: 14px;
    }
    /* Kill the default form-group gap so buttons align to the field bottoms. */
    .tpl-filter .form-group { margin-bottom: 0; }

    /* Keep the Action column tidy: center the button and stop the column from
       swallowing the table's leftover width. */
    #due-fees-table th:last-child,
    #due-fees-table td:last-child { text-align: center; white-space: nowrap; }
</style>
@endpush

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="mb-0">
        Collect Student Fees 
        <a href="{{ route('school.collect-fees.rapid') }}" class="btn btn-xs tpl-btn-ghost ml-2">
            <i class="fas fa-bolt"></i> Rapid Mode (Tally Style)
        </a>
    </h3>
    @if(isset($student) && $student)
        <a href="{{ route('school.collect-fees.index') }}" class="btn btn-sm tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    @endif
</div>
@stop

@section('content')


@if(session('success'))
<div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle"></i> {!! session('error') !!}</div>
@endif

@if(!empty($pinnedCollectWarning))
<div class="alert alert-warning"><i class="fas fa-lock mr-1"></i> {{ $pinnedCollectWarning }} Payments for this student are disabled while viewing this session.</div>
@endif

@if(!$student)
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-filter"></i> Filter Students with Due Fees</h5>
    </div>
    <div class="tpl-card-body">
        <form method="GET" action="{{ route('school.collect-fees.index') }}" class="tpl-form tpl-filter">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group"><label>@term('class')</label><select name="class_id" id="class_id" class="form-control">
                            <option value="">-- All @terms('class') --</option>@foreach($classes as $class)<option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>@endforeach
                        </select></div>
                </div>
                <div class="col-md-3">
                    <div class="form-group"><label>@term('section')</label><select name="section_id" id="section_id" class="form-control">
                            <option value="">-- All @terms('section') --</option>
                        </select></div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Search by Admission No or Name</label>
                        <select name="admission_no" id="admission_no_select" class="form-control">
                            @if(request('admission_no'))
                                <option value="{{ request('admission_no') }}" selected>
                                    @if(isset($student))
                                        {{ $student->first_name }} {{ $student->last_name }} ({{ $student->admission_no }})
                                    @else
                                        {{ request('admission_no') }}
                                    @endif
                                </option>
                            @endif
                        </select>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group"><button type="submit" class="btn tpl-btn-primary">Filter</button><a href="{{ route('school.collect-fees.index') }}" class="btn tpl-btn-ghost ml-1">Clear</a></div>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Main Content --}}
@if($student)
{{-- LEDGER MODE lives inside its own card; the due-list (report mode) builds its
     own .tpl-dt-card via tplDataTable(), so it is not wrapped here. --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-body">
        {{-- Ledger scope toggle: full history (default) vs this session's fee groups --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div class="btn-group btn-group-sm">
                <a href="{{ route('school.collect-fees.index', ['admission_no' => $student->admission_no]) }}"
                   class="btn {{ $feesScope ? 'btn-outline-secondary' : 'btn-primary' }}">
                    <i class="fas fa-history"></i> All years
                </a>
                <a href="{{ route('school.collect-fees.index', ['admission_no' => $student->admission_no, 'fees_scope' => 'session']) }}"
                   class="btn {{ $feesScope ? 'btn-primary' : 'btn-outline-secondary' }}">
                    <i class="fas fa-filter"></i> This session{{ $feesScopeLabel ? ' (' . $feesScopeLabel . ')' : '' }}
                </a>
            </div>
            @if($feesScope)
                <small class="text-muted mt-1">
                    <i class="fas fa-eye-slash"></i>
                    @if($hiddenFeeGroups > 0)
                        {{ $hiddenFeeGroups }} fee {{ Str::plural('group', $hiddenFeeGroups) }} from other years hidden —
                    @endif
                    totals below reflect this view only, not the student's full balance.
                </small>
            @endif
        </div>
        {{-- LEDGER MODE: Show the detailed student ledger --}}
        @include('school.fees.collect-fees._student-ledger', ['student' => $student])
    </div>
</div>
@else
{{-- REPORT MODE: due-list builds its own .tpl-dt-card via tplDataTable() --}}
@include('school.fees.collect-fees._due-list', ['dueStudents' => $dueStudents])
@endif

{{-- Modals are kept in the main file so they can be triggered from the ledger partial --}}
<div class="modal fade" id="collectFeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Collect Fees</h5><button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="{{ route('school.collect-fees.store') }}" method="POST"> @csrf
                <input type="hidden" name="student_id" value="{{ $student->id ?? '' }}">
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label>Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Payment Mode</label>
                            <select name="payment_mode" class="form-control" id="payment_mode_select" required>
                                <option value="Cash">Cash</option>
                                <option value="Card / POS">Card / POS</option>
                                <option value="QR / UPI">QR / UPI</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Other">Other</option>
                            </select>
                            <div class="mt-2 text-info">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="useWallet" name="use_wallet" value="1">
                                    <label class="custom-control-label" for="useWallet">Use Wallet Balance ({{ config('school.currency_symbol') }} {{ number_format($student->wallet_balance ?? 0, 2) }})</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Deposit To (Account)</label>
                            <select name="target_bank_account_id" class="form-control" required>
                                @foreach($bankAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ $account->account_type == 'cash' ? 'selected' : '' }}>
                                    {{ $account->display_name }} ({{ ucfirst($account->account_type) }})
                                </option>
                                @endforeach
                                @if($bankAccounts->isEmpty())
                                <option value="" disabled selected>No Accounts Found</option>
                                @endif
                            </select>
                        </div>
                        
                        <div class="form-group col-md-12 mt-2" id="transaction_id_container" style="display: none;">
                            <label>Reference No. / Cheque No. / Transaction ID</label>
                            <input type="text" name="transaction_id" class="form-control" placeholder="Enter details (Optional)">
                        </div>
                        <div class="form-group col-md-4 mt-2">
                            <label>School Receipt No.</label>
                            <input type="text" name="school_receipt_no" class="form-control" placeholder="Manual Receipt (Optional)">
                        </div>
                        <div class="form-group col-md-8 mt-2">
                            <label>Special Note</label>
                            <textarea name="special_note" class="form-control" rows="1" placeholder="Any remarks... (Optional)"></textarea>
                        </div>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Fee Type</th>
                                <th>Amount Due</th>
                                <th>Paying</th>
                                <th>Discount</th>
                                <th>Fine</th>
                            </tr>
                        </thead>
                        <tbody id="payment-details-body"></tbody>
                    </table>
                    <hr>
                    <h4>Total Payable: <span id="total-payable">config('school.currency_symbol') . 0.00</span></h4>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" name="action" value="save" class="btn tpl-btn-ghost">Save Payment</button>
                    <button type="submit" name="action" value="save_print" class="btn tpl-btn-primary"><i class="fas fa-print mr-1"></i>Save &amp; Print Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // --- JavaScript for the Student Ledger View ---
        function toggleCollectButton() {
            $('#collect-selected-btn').prop('disabled', $('.fee-item-checkbox:checked').length === 0);
        }
        $('.check-all').change(function() {
            $(this).closest('table').find('.fee-item-checkbox').prop('checked', $(this).is(':checked')).change();
        });
        $('.fee-item-checkbox').change(function() {
            toggleCollectButton();
        });
        $('#collect-selected-btn').click(function() {
            let paymentBody = $('#payment-details-body');
            paymentBody.empty();
            $('.fee-item-checkbox:checked').each(function(index) {
                let itemId = $(this).data('item-id');
                let dueAmount = parseFloat($(this).data('due-amount'));
                let feeName = $(this).data('fee-name');
                let fine = parseFloat($(this).data('fine')) || 0;
                // Paying defaults to base due + fine, because the backend treats the
                // "amount" field as TOTAL cash (fee principal + fine). Defaulting to the
                // base due alone under-pays the fee principal by the fine and leaves a
                // phantom balance. See CollectFeeController::store (feePortion = amount - fine).
                let payDefault = (dueAmount + fine).toFixed(2);
                let row = `<tr data-base-due="${dueAmount.toFixed(2)}"><td>${feeName}<input type="hidden" name="fees[${index}][item_id]" value="${itemId}"></td><td>${(dueAmount + fine).toFixed(2)}</td><td><input type="number" name="fees[${index}][amount]" class="form-control payment-amount" value="${payDefault}" data-previous-max="${payDefault}" max="${payDefault}" min="0" step="0.01" required></td><td><input type="number" name="fees[${index}][discount]" class="form-control payment-discount" value="0.00" max="${dueAmount.toFixed(2)}" min="0" step="0.01" required></td><td><input type="number" name="fees[${index}][fine]" class="form-control payment-fine" value="${fine.toFixed(2)}" step="0.01" required></td></tr>`;
                paymentBody.append(row);
            });
            updateTotalPayable();
        });

        function updateTotalPayable() {
            let total = 0;
            $('#payment-details-body tr').each(function() {
                let amount = parseFloat($(this).find('.payment-amount').val()) || 0;
                // Note: The Paying amount (payment-amount) already represents cash handed over.
                // We do NOT add the fine here again because the Paying amount field logically INCLUDES the fine the user is paying.
                // If they pay the fine, the payment-amount goes up. The total payable is exactly the sum of payment-amount fields.
                total += amount;
            });
            $('#total-payable').text(total.toFixed(2));
        }

        $(document).on('input', '.payment-discount, .payment-fine', function() {
            let tr = $(this).closest('tr');
            let baseDue = parseFloat(tr.data('base-due')) || 0;
            let discountInput = tr.find('.payment-discount');
            let discount = parseFloat(discountInput.val()) || 0;
            let fine = parseFloat(tr.find('.payment-fine').val()) || 0;
            let currentPayment = parseFloat(tr.find('.payment-amount').val()) || 0;

            // VALIDATION: Cap discount to never exceed the fee amount due
            if (discount > baseDue) {
                discount = baseDue;
                discountInput.val(discount.toFixed(2));
            }
            if (discount < 0) {
                discount = 0;
                discountInput.val('0.00');
            }

            // Auto-calculate the logical MAX cash amount to pay if they clear the full remaining balance
            let maxPayable = Math.max(0, baseDue + fine - discount);

            // Update the max validation limit
            tr.find('.payment-amount').attr('max', maxPayable.toFixed(2));

            // Only overwrite the user's payment input if it now exceeds the newly calculated maximum
            if (currentPayment > maxPayable) {
                tr.find('.payment-amount').val(maxPayable.toFixed(2));
            } else if (currentPayment === parseFloat(tr.find('.payment-amount').attr('data-previous-max') || baseDue)) {
                // UX Sugar: If they were paying the absolute maximum before, and they change the fine/discount, we auto-update the payment to the NEW maximum for convenience.
                tr.find('.payment-amount').val(maxPayable.toFixed(2));
            }
            
            tr.find('.payment-amount').attr('data-previous-max', maxPayable.toFixed(2));

            updateTotalPayable();
        });

        // Initialize previous-max for all newly added rows
        $(document).on('focus', '.payment-amount', function() {
            if (!$(this).attr('data-previous-max')) {
                $(this).attr('data-previous-max', $(this).attr('max'));
            }
        });

        $(document).on('input', '.payment-amount', function() {
            updateTotalPayable();
        });

        // --- JavaScript for the Filter/Report View ---
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            if (classId) {
                $.ajax({
                    url: '{{ url("school/get-sections") }}/' + classId,
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
                        $.each(data, function(key, value) {
                            let currentSectionId = '{{ request("section_id") }}';
                            let isSelected = value.id == currentSectionId ? 'selected' : '';
                            sectionSelect.append(`<option value="${value.id}" ${isSelected}>${value.name}</option>`);
                        });
                    }
                });
            } else {
                sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
            }
        });
        if ($('#class_id').val()) {
            $('#class_id').trigger('change');
        }


        // Server-side DataTable via the shared TPL initializer (tpl-datatable.js):
        // toolbar layout, export/colvis buttons, language and the .tpl-table skin
        // all come from the defaults — only ajax/columns are page-specific.
        let dueFeesTable = tplDataTable('#due-fees-table', {
            tplTitle: '<i class="fas fa-file-invoice-dollar"></i> Students with Due Fees',
            tplView: {
                key: 'collect-due-fees',
                card: function (d) {
                    return '<div class="tpl-dt-gcard">' +
                        '<div class="tpl-gc-title">' + (d.student_name || '-') + '</div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Admission No</span><div class="tpl-gc-value">' + (d.admission_no || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">@term('class') (@term('section'))</span><div class="tpl-gc-value">' + (d.class_section || '-') + '</div></div>' +
                        '<div class="tpl-gc-field"><span class="tpl-gc-label">Total Due</span><div class="tpl-gc-value">' + (d.total_due || '-') + '</div></div>' +
                        '<div class="tpl-gc-actions">' + (d.action || '') + '</div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("school.collect-fees.data") }}',
                data: function(d) {
                    let currentSectionVal = $('#section_id').val();
                    // Prevent returning all sections on initial page load if AJAX is still populating the dependent dropdown
                    if (!currentSectionVal && $('#section_id').find('option:first').text().includes('Loading')) {
                        currentSectionVal = '{{ request("section_id") }}';
                    }
                    d.class_id = $('#class_id').val();
                    d.section_id = currentSectionVal;
                }
            },
            columns: [{
                    data: 'admission_no',
                    name: 'admission_no'
                },
                {
                    data: 'student_name',
                    name: 'student_name',
                    orderable: true,
                    searchable: true
                },
                {
                    data: 'class_section',
                    name: 'class_section',
                    orderable: true,
                    searchable: false
                },
                {
                    data: 'total_due',
                    name: 'total_due',
                    orderable: true,
                    searchable: false
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    width: '170px'
                }
            ],
            "ordering": true,
            "info": true
        });

        // Reload table on filter change
        $('#class_id, #section_id').change(function() {
            dueFeesTable.ajax.reload();
        });

        // Initialize Select2 AJAX for Student Search
        $('#admission_no_select').select2({
            theme: 'bootstrap4',
            placeholder: 'Type name or admission no...',
            allowClear: true,
            ajax: {
                url: '{{ route("school.collect-fees.rapid.student-suggestions") }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term // search term
                    };
                },
                processResults: function (data) {
                    return {
                        results: $.map(data, function (item) {
                            return {
                                text: item.text,
                                id: item.admission_no // Submit the admission_no to match standard backend filter logic
                            }
                        })
                    };
                },
                cache: true
            }
        });
        $('#payment_mode_select').change(function() {
            if ($(this).val() !== 'Cash') {
                $('#transaction_id_container').slideDown();
            } else {
                $('#transaction_id_container').slideUp();
                $('input[name="transaction_id"]').val('');
            }
        });

    });
</script>
@stop