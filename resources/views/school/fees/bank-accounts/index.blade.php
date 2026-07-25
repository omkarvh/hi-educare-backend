@extends('adminlte::page')

@section('title', 'Bank Accounts')

@section('content_header')@stop

@section('css')
<style>
    .ba-ledger-btn { padding: 5px 12px; font-size: 13px; }
    .ba-actions { display: inline-flex; align-items: center; gap: 6px; justify-content: flex-end; }
    .ba-bank-sub { font-size: 12px; color: var(--tpl-text-muted); }
</style>
@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'bank-accounts'])
@include('school.partials._alerts')

<div class="d-flex justify-content-end mb-3">
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#addAccountModal">
        <i class="fas fa-plus mr-1"></i> Add New Account
    </button>
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-university"></i> Bank &amp; Cash Accounts</h5>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table" style="width:100%">
            <thead>
                <tr>
                    <th>Account Name</th>
                    <th>Type</th>
                    <th>Bank / Branch</th>
                    <th>Account No</th>
                    <th class="text-right">Current Balance</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                <tr>
                    <td class="acc-name">{{ $account->account_name }}</td>
                    <td>
                        @if($account->account_type == 'bank')
                            <span class="tpl-chip is-green"><i class="fas fa-university mr-1"></i>Bank</span>
                        @else
                            <span class="tpl-chip is-blue"><i class="fas fa-money-bill-wave mr-1"></i>Cash</span>
                        @endif
                    </td>
                    <td>
                        {{ $account->bank_name ?? '—' }}
                        @if($account->branch_name)<div class="ba-bank-sub">{{ $account->branch_name }}</div>@endif
                    </td>
                    <td class="text-nowrap">{{ $account->account_number ?? '—' }}</td>
                    <td class="text-right text-nowrap acc-amount">
                        {{ config('school.currency_symbol') }} {{ number_format($account->current_balance, 2) }}
                    </td>
                    <td class="text-right">
                        <div class="ba-actions">
                            <a href="{{ route('school.bank-accounts.ledger', $account->id) }}" class="btn tpl-btn-ghost ba-ledger-btn" title="View Ledger">
                                <i class="fas fa-list-alt mr-1"></i> Ledger
                            </a>
                            <button class="tpl-icon-btn edit-btn"
                                data-id="{{ $account->id }}"
                                data-name="{{ $account->account_name }}"
                                data-type="{{ $account->account_type }}"
                                data-number="{{ $account->account_number }}"
                                data-bank="{{ $account->bank_name }}"
                                data-ifsc="{{ $account->ifsc_code }}"
                                data-branch="{{ $account->branch_name }}"
                                data-toggle="modal" data-target="#editAccountModal" title="Edit account">
                                <i class="fas fa-pen"></i>
                            </button>
                            <form action="{{ route('school.bank-accounts.destroy', $account->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this account?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tpl-icon-btn is-danger" title="Delete account"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-university"></i></div>
                            <div class="tpl-empty-title">No accounts yet</div>
                            <div class="tpl-empty-sub">Add a bank or cash account to start tracking funds.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Add Modal --}}
<div class="modal fade" id="addAccountModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('school.bank-accounts.store') }}" method="POST">
            @csrf
            <div class="modal-content tpl-form">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Account</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" class="form-control" placeholder="e.g. SBI Main, Petty Cash" required>
                    </div>
                    <div class="form-group">
                        <label>Type <span class="text-danger">*</span></label>
                        <select name="account_type" class="form-control" id="addType" onchange="toggleBankFields('add')" required>
                            <option value="bank">Bank Account</option>
                            <option value="cash">Cash Account</option>
                        </select>
                    </div>

                    <div id="addBankFields">
                        <div class="form-group">
                            <label>Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" placeholder="e.g. State Bank of India">
                        </div>
                        <div class="form-group">
                            <label>Account Number <span class="text-danger">*</span></label>
                            <input type="text" name="account_number" class="form-control" placeholder="xxxxxxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label>Branch / IFSC</label>
                            <input type="text" name="branch_name" class="form-control" placeholder="Main Branch / SBIN000xxxx">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label>Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Account</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="editAccountModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="editForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-content tpl-form">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Account</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" id="editName" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="account_type" class="form-control" id="editType" onchange="toggleBankFields('edit')" required>
                            <option value="bank">Bank Account</option>
                            <option value="cash">Cash Account</option>
                        </select>
                    </div>

                    <div id="editBankFields">
                        <div class="form-group">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" id="editBankName" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" id="editNumber" class="form-control">
                        </div>
                        <div class="form-group mb-0">
                            <label>Branch / IFSC</label>
                            <input type="text" name="branch_name" id="editBranch" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Account</button>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
    function toggleBankFields(mode) {
        let type = $('#' + mode + 'Type').val();
        if(type === 'cash') {
            $('#' + mode + 'BankFields').hide();
        } else {
            $('#' + mode + 'BankFields').show();
        }
    }

    $('.edit-btn').click(function() {
        let id = $(this).data('id');
        let name = $(this).data('name');
        let type = $(this).data('type');
        let bank = $(this).data('bank');
        let number = $(this).data('number');
        let branch = $(this).data('branch');

        $('#editName').val(name);
        $('#editType').val(type);
        $('#editBankName').val(bank);
        $('#editNumber').val(number);
        $('#editBranch').val(branch);

        // Update action URL
        let url = "{{ route('school.bank-accounts.update', ':id') }}";
        url = url.replace(':id', id);
        $('#editForm').attr('action', url);

        toggleBankFields('edit');
    });
</script>
@stop
