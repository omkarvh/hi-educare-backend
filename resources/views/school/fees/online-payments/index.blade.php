@extends('adminlte::page')

@section('title', 'Online Payment Transactions')

@section('plugins.Datatables', true)

@section('content_header')@stop

@section('css')
<style>
    .op-act { display: inline-flex; gap: 6px; justify-content: flex-end; }
    .op-act-btn {
        width: 32px; height: 32px; border: none; border-radius: 6px;
        display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 13px; transition: background-color .15s ease, color .15s ease;
    }
    .op-approve { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .op-approve:hover { background: var(--tpl-green); color: #fff; }
    .op-reject { background: var(--tpl-red-soft); color: var(--tpl-red); }
    .op-reject:hover { background: var(--tpl-red); color: #fff; }
    .op-view-btn { padding: 4px 10px; font-size: 12.5px; }
    .op-order { font-weight: 600; color: var(--tpl-primary); }
    .op-amount { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'online-payments'])
@include('school.partials._alerts')

<table id="payments-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Order Details</th>
            <th>Student</th>
            <th>Amount</th>
            <th class="text-center">Status</th>
            <th class="text-center">Proof</th>
            <th>Date</th>
            <th class="text-right" style="min-width: 120px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($paymentRecords as $record)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td>
                <span class="op-order">{{ $record->order_id }}</span>
                @if($record->transaction_id)
                    <div class="text-muted small"><i class="fas fa-receipt"></i> {{ $record->transaction_id }}</div>
                @endif
            </td>
            <td>{{ $record->studentFee->student->full_name ?? 'N/A' }}</td>
            <td>
                <span class="op-amount">{{ config('school.currency_symbol') . number_format($record->amount, 2) }}</span>
                <div class="text-muted small">Total: {{ config('school.currency_symbol') . number_format($record->total_amount, 2) }}</div>
            </td>
            <td class="text-center">
                @if($record->status == 'successful')
                    <span class="tpl-chip is-green"><i class="fas fa-check-circle mr-1"></i>Successful</span>
                @elseif($record->status == 'pending_verification')
                    <span class="tpl-chip is-amber"><i class="fas fa-clock mr-1"></i>Verify Now</span>
                @elseif($record->status == 'failed')
                    <span class="tpl-chip is-red"><i class="fas fa-times-circle mr-1"></i>Rejected</span>
                    @if($record->admin_note)
                        <i class="fas fa-info-circle text-danger ml-1" data-toggle="tooltip" title="{{ $record->admin_note }}"></i>
                    @endif
                @else
                    <span class="tpl-chip is-muted">{{ ucfirst($record->status) }}</span>
                @endif
            </td>
            <td class="text-center">
                @if($record->proof_file)
                    <button class="btn tpl-btn-ghost op-view-btn" data-toggle="modal" data-target="#proofModal_{{ $record->id }}">
                        <i class="fas fa-image mr-1"></i> View
                    </button>
                @else
                    <span class="text-muted small">—</span>
                @endif
            </td>
            <td class="text-secondary small text-nowrap" data-order="{{ $record->created_at->timestamp }}">
                {{ $record->created_at->format('d M, Y') }}<br>
                {{ $record->created_at->format('h:i A') }}
            </td>
            <td class="text-right">
                @if($record->status != 'successful')
                    <div class="op-act">
                        <button class="op-act-btn op-approve" data-toggle="modal" data-target="#approveModal_{{ $record->id }}" title="Approve Payment">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="op-act-btn op-reject" data-toggle="modal" data-target="#rejectModal_{{ $record->id }}" title="Reject Payment">
                            <i class="fas fa-ban"></i>
                        </button>
                    </div>
                @else
                    <span class="text-success font-weight-bold text-nowrap"><i class="fas fa-check-double"></i> Paid</span>
                @endif
            </td>
        </tr>

        {{-- 1. PROOF VIEW MODAL --}}
        @if($record->proof_file)
        <div class="modal fade" id="proofModal_{{ $record->id }}">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fas fa-file-image"></i> Payment Proof</h5>
                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body text-center bg-light">
                        <img src="{{ \App\Support\Media::url($record->proof_file) }}" class="img-fluid shadow-sm rounded" style="max-height: 600px;" alt="Proof">
                        <div class="mt-3 p-3 bg-white rounded shadow-sm border text-left d-inline-block">
                            <p class="mb-1 text-muted">Submitted Ref/UTR:</p>
                            <h4 class="mb-0 text-primary">{{ $record->transaction_id ?? 'N/A' }}</h4>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- 2. APPROVE MODAL --}}
        <div class="modal fade" id="approveModal_{{ $record->id }}">
            <div class="modal-dialog">
                <div class="modal-content tpl-form">
                    <form action="{{ route('school.online-payments.approve', $record->id) }}" method="POST">
                        @csrf
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title"><i class="fas fa-check-circle"></i> Approve Payment</h5>
                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="tpl-banner mb-3">
                                <strong>Amount:</strong> {{ config('school.currency_symbol') . number_format($record->amount, 2) }}<br>
                                <strong>Order ID:</strong> {{ $record->order_id }}
                            </div>
                            <div class="form-group mb-0">
                                <label>Transaction ID / UTR <span class="text-danger">*</span></label>
                                <input type="text" name="transaction_id" class="form-control" value="{{ $record->transaction_id }}" required>
                                <small class="text-muted">Ensure this matches your bank statement.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i> Confirm & Approve</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- 3. REJECT MODAL --}}
        <div class="modal fade" id="rejectModal_{{ $record->id }}">
            <div class="modal-dialog">
                <div class="modal-content tpl-form">
                    <form action="{{ route('school.online-payments.reject', $record->id) }}" method="POST">
                        @csrf
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title"><i class="fas fa-ban"></i> Reject Payment</h5>
                            <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <p class="text-danger font-weight-bold">Are you sure you want to reject this payment?</p>
                            <div class="form-group mb-0">
                                <label>Reason for Rejection <span class="text-danger">*</span></label>
                                <textarea name="admin_note" class="form-control" rows="3" required placeholder="e.g. Invalid screenshot, Amount mismatch, Duplicate entry…"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger"><i class="fas fa-times mr-1"></i> Reject Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @endforeach
    </tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Activate Tooltips
        $('[data-toggle="tooltip"]').tooltip();

        tplDataTable('#payments-table', {
            tplTitle: '<i class="fas fa-money-check-alt"></i> Payment Attempts &amp; Verifications',
            tplView: { key: 'school-online-payments' },
            order: [[6, 'desc']],
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: [5, 7], orderable: false, searchable: false }
            ],
            language: { searchPlaceholder: 'Search payments…' }
        });
    });
</script>
@stop
