@extends('adminlte::page')
@section('title', 'Fee Challans')
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('css')
<style>
    /* Full-colour summary boxes (clickable filter shortcuts) */
    .fc-box { border-radius: var(--tpl-radius); overflow: hidden; color: #fff; box-shadow: 0 4px 12px rgba(17, 24, 39, .12); position: relative; }
    .fc-box-inner { padding: 14px 16px; position: relative; z-index: 1; }
    .fc-box-num { font-size: 2rem; font-weight: 800; line-height: 1; }
    .fc-box-label { font-size: .82rem; font-weight: 600; margin-top: 4px; }
    .fc-box-sub { font-size: .7rem; opacity: .85; }
    .fc-box-ico { position: absolute; right: 14px; top: 14px; font-size: 3rem; opacity: .22; z-index: 0; }
    .fc-box-foot { display: block; padding: 8px 16px; background: rgba(0, 0, 0, .12); color: #fff; font-size: .78rem; font-weight: 600; text-decoration: none; transition: background-color .15s ease; }
    .fc-box-foot:hover { background: rgba(0, 0, 0, .2); color: #fff; text-decoration: none; }
    .fc-c-amber { background: linear-gradient(135deg, #f0b429, #e0a800); }
    .fc-c-green { background: linear-gradient(135deg, #2fbd52, #28a745); }
    .fc-c-red   { background: linear-gradient(135deg, #e5495a, #dc3545); }
    .fc-c-gray  { background: linear-gradient(135deg, #7a828a, #6c757d); }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'fee-challans'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
    <h3 class="m-0 text-dark font-weight-bold"><i class="fas fa-file-invoice-dollar mr-2"></i>Fee Challans</h3>
    <div class="d-flex flex-wrap" style="gap: 8px;">
        <button class="btn tpl-btn-ghost" data-toggle="modal" data-target="#howItWorksModal">
            <i class="fas fa-question-circle mr-1"></i> How it Works
        </button>
        <a href="{{ route('school.fee-challans.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Generate Challan
        </a>
    </div>
</div>

{{-- Filter --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <div class="row align-items-end">
            <div class="col-md-3 col-6 form-group">
                <label for="filter-status">Status</label>
                <select id="filter-status" class="form-control">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Awaiting Payment</option>
                    <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="cancelled" {{ $statusFilter === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3 col-6 form-group">
                <label for="filter-class">@term('class')</label>
                <select id="filter-class" class="form-control">
                    <option value="">All @terms('class')</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label for="filter-student">Search Student</label>
                <input type="text" id="filter-student" class="form-control" placeholder="Name or Admission No…">
            </div>
            <div class="col-md-2 form-group">
                <button id="btn-filter" class="btn tpl-btn-primary btn-block"><i class="fas fa-search mr-1"></i> Search</button>
            </div>
        </div>
    </div>
</div>

{{-- Summary Cards --}}
<div class="row mb-2">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fc-box fc-c-amber">
            <div class="fc-box-inner">
                <i class="fas fa-clock fc-box-ico"></i>
                <div class="fc-box-num">{{ $stats['pending'] }}</div>
                <div class="fc-box-label">Awaiting Payment</div>
                <div class="fc-box-sub">{{ config('school.currency_symbol') }}{{ number_format((float) $stats['pending_amount'], 2) }} outstanding</div>
            </div>
            <a href="{{ route('school.fee-challans.index', ['status' => 'pending']) }}" class="fc-box-foot">View Pending <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fc-box fc-c-green">
            <div class="fc-box-inner">
                <i class="fas fa-check-circle fc-box-ico"></i>
                <div class="fc-box-num">{{ $stats['paid'] }}</div>
                <div class="fc-box-label">Paid</div>
                <div class="fc-box-sub">{{ config('school.currency_symbol') }}{{ number_format((float) $stats['paid_amount'], 2) }} collected</div>
            </div>
            <a href="{{ route('school.fee-challans.index', ['status' => 'paid']) }}" class="fc-box-foot">View Paid <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fc-box fc-c-red">
            <div class="fc-box-inner">
                <i class="fas fa-exclamation-triangle fc-box-ico"></i>
                <div class="fc-box-num">{{ $stats['overdue'] }}</div>
                <div class="fc-box-label">Overdue</div>
                <div class="fc-box-sub">Past due date &amp; unpaid</div>
            </div>
            <a href="#" class="fc-box-foot" onclick="$('#filter-status').val('pending').trigger('change'); return false;">Filter Overdue <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="fc-box fc-c-gray">
            <div class="fc-box-inner">
                <i class="fas fa-times-circle fc-box-ico"></i>
                <div class="fc-box-num">{{ $stats['cancelled'] }}</div>
                <div class="fc-box-label">Cancelled</div>
                <div class="fc-box-sub">Voided challans</div>
            </div>
            <a href="{{ route('school.fee-challans.index', ['status' => 'cancelled']) }}" class="fc-box-foot">View Cancelled <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

{{-- Data Table --}}
<table id="challans-table" class="table tpl-table w-100">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Challan No</th>
            <th>Student</th>
            <th>Admission No</th>
            <th>@term('class')</th>
            <th>Type</th>
            <th class="text-right">Amount</th>
            <th>Due Date</th>
            <th class="text-center">Status</th>
            <th class="text-right" width="150">Actions</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

{{-- How It Works Modal --}}
<div class="modal fade" id="howItWorksModal" tabindex="-1" role="dialog" aria-labelledby="howItWorksLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="howItWorksLabel">
                    <i class="fas fa-book-reader mr-2"></i>Fee Challans — Complete Guide
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">

                {{-- What is a Challan --}}
                <div class="card card-outline card-info mb-3">
                    <div class="card-header py-2">
                        <h6 class="card-title mb-0"><i class="fas fa-info-circle mr-1 text-info"></i>What is a Fee Challan?</h6>
                    </div>
                    <div class="card-body py-2">
                        <p class="mb-1">A <strong>Fee Challan</strong> (also called a <em>Demand Slip</em> or <em>Voucher</em>) is a <strong>pre-payment document</strong> you issue to parents/guardians. It tells them exactly how much to pay, for what, and by when.</p>
                        <div class="alert alert-warning py-2 mb-0">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Important:</strong> A challan is NOT a receipt. It's a request to pay. A proper <strong>Fee Receipt</strong> is generated only after you record the payment.
                        </div>
                    </div>
                </div>

                {{-- Three Types --}}
                <div class="card card-outline card-success mb-3">
                    <div class="card-header py-2">
                        <h6 class="card-title mb-0"><i class="fas fa-layer-group mr-1 text-success"></i>Three Types of Challans</h6>
                    </div>
                    <div class="card-body py-2">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-2 text-center">
                                        <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                        <h6 class="font-weight-bold">Fee Payment</h6>
                                        <small class="text-muted">Linked to specific pending fee items (tuition, exam fee, etc). When paid, each fee item is updated as partially/fully paid and a Fee Receipt is generated.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-2 text-center">
                                        <i class="fas fa-wallet fa-2x text-info mb-2"></i>
                                        <h6 class="font-weight-bold">Wallet Top-up</h6>
                                        <small class="text-muted">Credits the student's wallet with a specific amount. Useful for advance deposits or excess payments. The wallet balance can later be used against future fee dues.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light mb-0">
                                    <div class="card-body py-2 text-center">
                                        <i class="fas fa-receipt fa-2x text-warning mb-2"></i>
                                        <h6 class="font-weight-bold">Miscellaneous</h6>
                                        <small class="text-muted">For non-fee collections (uniform cost, event charges, etc). Recorded as income in the school's accounts under a dedicated income head.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Lifecycle --}}
                <div class="card card-outline card-primary mb-3">
                    <div class="card-header py-2">
                        <h6 class="card-title mb-0"><i class="fas fa-exchange-alt mr-1 text-primary"></i>Challan Lifecycle</h6>
                    </div>
                    <div class="card-body py-2">
                        <div class="row text-center">
                            <div class="col">
                                <div class="p-2">
                                    <span class="badge badge-lg badge-warning px-3 py-2" style="font-size:14px">
                                        <i class="fas fa-plus-circle mr-1"></i>CREATED
                                    </span>
                                    <div class="mt-1"><small>Admin generates challan</small></div>
                                </div>
                            </div>
                            <div class="col-auto d-flex align-items-center">
                                <i class="fas fa-arrow-right text-muted"></i>
                            </div>
                            <div class="col">
                                <div class="p-2">
                                    <span class="badge badge-lg badge-info px-3 py-2" style="font-size:14px">
                                        <i class="fas fa-print mr-1"></i>PRINTED
                                    </span>
                                    <div class="mt-1"><small>Give demand slip to parent</small></div>
                                </div>
                            </div>
                            <div class="col-auto d-flex align-items-center">
                                <i class="fas fa-arrow-right text-muted"></i>
                            </div>
                            <div class="col">
                                <div class="p-2">
                                    <span class="badge badge-lg badge-success px-3 py-2" style="font-size:14px">
                                        <i class="fas fa-check-circle mr-1"></i>PAID
                                    </span>
                                    <div class="mt-1"><small>Parent pays, admin records it</small></div>
                                </div>
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="row text-center">
                            <div class="col">
                                <span class="badge badge-secondary px-2 py-1"><i class="fas fa-times mr-1"></i>CANCELLED</span>
                                <small class="d-block text-muted mt-1">Admin can cancel any pending challan</small>
                            </div>
                            <div class="col">
                                <span class="badge badge-danger px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i>OVERDUE</span>
                                <small class="d-block text-muted mt-1">Pending challans past their due date</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step by Step --}}
                <div class="card card-outline card-dark mb-3">
                    <div class="card-header py-2">
                        <h6 class="card-title mb-0"><i class="fas fa-list-ol mr-1"></i>Step-by-Step Guide</h6>
                    </div>
                    <div class="card-body py-2">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td width="40" class="text-center"><span class="badge badge-primary rounded-circle" style="width:28px;height:28px;line-height:20px;font-size:14px">1</span></td>
                                    <td>
                                        <strong>Generate Challan</strong><br>
                                        <small class="text-muted">Click <em>"+ Generate Challan"</em> → Select student → Choose type (Fee Payment / Wallet / Misc) → Pick fee items or enter amount → Set due date → Save</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center"><span class="badge badge-info rounded-circle" style="width:28px;height:28px;line-height:20px;font-size:14px">2</span></td>
                                    <td>
                                        <strong>Print & Distribute</strong><br>
                                        <small class="text-muted">Print the demand slip and hand it to the parent. The printout clearly states it's a <em>"Demand Slip"</em> — not a receipt — to avoid confusion.</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center"><span class="badge badge-warning rounded-circle" style="width:28px;height:28px;line-height:20px;font-size:14px">3</span></td>
                                    <td>
                                        <strong>Parent Makes Payment</strong><br>
                                        <small class="text-muted">Parent pays at the school counter (Cash, UPI, Card) or via bank deposit.</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center"><span class="badge badge-success rounded-circle" style="width:28px;height:28px;line-height:20px;font-size:14px">4</span></td>
                                    <td>
                                        <strong>Record Payment</strong><br>
                                        <small class="text-muted">Open the challan → Click <em>"Record Payment"</em> → Select payment mode, date, and <strong>bank account</strong> (required for ledger) → Confirm.</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center"><span class="badge badge-dark rounded-circle" style="width:28px;height:28px;line-height:20px;font-size:14px">5</span></td>
                                    <td>
                                        <strong>Automatic Accounting</strong><br>
                                        <small class="text-muted">The system automatically:
                                            <ul class="mb-0 mt-1">
                                                <li><strong>Fee Payment:</strong> Creates a Fee Deposit + Receipt, marks fee items as paid, updates student fee summary</li>
                                                <li><strong>Wallet Top-up:</strong> Credits student wallet + creates Income entry in bank ledger</li>
                                                <li><strong>Miscellaneous:</strong> Creates Income entry under "Challan Collection" head in bank ledger</li>
                                            </ul>
                                        </small>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Accounting Impact --}}
                <div class="card card-outline card-danger mb-0">
                    <div class="card-header py-2">
                        <h6 class="card-title mb-0"><i class="fas fa-balance-scale mr-1 text-danger"></i>Accounting & Ledger Impact</h6>
                    </div>
                    <div class="card-body py-2">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Type</th>
                                    <th>What Happens in Accounts</th>
                                    <th>Bank Ledger Entry</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge badge-success">Fee Payment</span></td>
                                    <td>Fee Deposit + Deposit Items created, fee items marked paid/partial, summary recalculated</td>
                                    <td><i class="fas fa-check text-success"></i> Shows as <strong>"Fee Collection"</strong> credit</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-info">Wallet Top-up</span></td>
                                    <td>Student wallet credited + Income record created under "Wallet Deposits" head</td>
                                    <td><i class="fas fa-check text-success"></i> Shows as <strong>"Income"</strong> credit</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-warning">Miscellaneous</span></td>
                                    <td>Income record created under "Challan Collection" head</td>
                                    <td><i class="fas fa-check text-success"></i> Shows as <strong>"Income"</strong> credit</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="alert alert-info py-2 mt-2 mb-0">
                            <i class="fas fa-shield-alt mr-1"></i>
                            <strong>Data Safety:</strong> This module does <u>not</u> modify any existing accounting tables or logic. It creates records through the same proven pathways used by the main fee collection system.
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                <a href="{{ route('school.fee-challans.create') }}" class="btn tpl-btn-primary">
                    <i class="fas fa-plus mr-1"></i>Generate Challan Now
                </a>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    let table = tplDataTable('#challans-table', {
        tplTitle: '<i class="fas fa-file-invoice-dollar"></i> Fee Challans',
        tplView: false,
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: '{{ route("school.fee-challans.data") }}',
            data: function(d) {
                d.status = $('#filter-status').val();
                d.class_id = $('#filter-class').val();
                d.student_search = $('#filter-student').val();
            }
        },
        columns: [
            { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
            { data: 'challan_number', name: 'challan_number' },
            { data: 'student_name', name: 'student_name', orderable: false },
            { data: 'admission_no', name: 'admission_no', orderable: false },
            { data: 'class_section', name: 'class_section', orderable: false, searchable: false },
            { data: 'type_badge', name: 'challan_type', searchable: false },
            { data: 'total_formatted', name: 'total_amount', searchable: false, className: 'text-right text-nowrap' },
            { data: 'due_date_formatted', name: 'due_date_formatted', searchable: false, className: 'text-nowrap' },
            { data: 'status_badge', name: 'status', searchable: false, className: 'text-center' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' }
        ],
        order: [[7, 'asc']],
        language: { searchPlaceholder: 'Search challans…' }
    });

    $('#btn-filter').click(function() { table.ajax.reload(); });
    $('#filter-status').change(function() { table.ajax.reload(); });
});
</script>
@stop
