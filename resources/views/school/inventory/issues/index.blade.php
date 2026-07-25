@extends('adminlte::page')
@section('title', 'Issue / Return Item')
@section('plugins.Datatables', true)
@section('content_header')@stop

@section('content')
@include('school.inventory.partials.header', ['activeTab' => 'issues'])
@include('school.partials._alerts')

<div class="row">
    {{-- ── Issue form ── --}}
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-share-square"></i> Issue New Item</h5>
            </div>
            <form action="{{ route('school.inventory.issues.store') }}" method="POST">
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
                                    {{ $item->name }} (Available: {{ $item->stock_quantity }} {{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('inventory_item_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <small class="form-text text-muted" id="issue-stock-hint"></small>
                    </div>

                    <div class="form-group">
                        <label for="issued_to_type">Issue To <span class="text-danger">*</span></label>
                        <select id="issued_to_type" name="issued_to_type"
                                class="form-control @error('issued_to_type') is-invalid @enderror" required>
                            <option value="staff" {{ old('issued_to_type', 'staff') == 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="student" {{ old('issued_to_type') == 'student' ? 'selected' : '' }}>Student</option>
                            <option value="department" {{ old('issued_to_type') == 'department' ? 'selected' : '' }}>Department</option>
                        </select>
                        @error('issued_to_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    {{-- Recipient selectors (only the active one is enabled/submitted) --}}
                    <div class="form-group recipient-group" data-type="staff">
                        <label for="recipient_staff">Staff Member <span class="text-danger">*</span></label>
                        <select name="issued_to_id" id="recipient_staff" class="form-control recipient-select" data-type="staff">
                            <option value="">-- Select Staff --</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}" {{ old('issued_to_type') === 'staff' && old('issued_to_id') == $member->id ? 'selected' : '' }}>
                                    {{ $member->user->name ?? 'Staff #'.$member->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group recipient-group" data-type="student" style="display:none;">
                        <label for="recipient_student">Student <span class="text-danger">*</span></label>
                        <select name="issued_to_id" id="recipient_student" class="form-control recipient-select" data-type="student" disabled>
                            <option value="">-- Select Student --</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" {{ old('issued_to_type') === 'student' && old('issued_to_id') == $student->id ? 'selected' : '' }}>
                                    {{ $student->full_name }} {{ $student->admission_no ? '('.$student->admission_no.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group recipient-group" data-type="department" style="display:none;">
                        <label for="recipient_department">Department <span class="text-danger">*</span></label>
                        <select name="issued_to_id" id="recipient_department" class="form-control recipient-select" data-type="department" disabled>
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('issued_to_type') === 'department' && old('issued_to_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('issued_to_id')<span class="text-danger small d-block mb-2">{{ $message }}</span>@enderror

                    <div class="row">
                        <div class="col-6 form-group">
                            <label for="quantity">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="quantity" min="1"
                                   class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                            @error('quantity')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-6 form-group">
                            <label for="issue_date">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" id="issue_date"
                                   class="form-control @error('issue_date') is-invalid @enderror"
                                   value="{{ old('issue_date', date('Y-m-d')) }}" required>
                            @error('issue_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="remarks">Remarks</label>
                        <textarea name="remarks" id="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-share-square mr-1"></i> Issue Item</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Log ── --}}
    <div class="col-lg-8 mb-3">
        <table class="table tpl-table" id="issues-table" style="width:100%">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Issued To</th>
                    <th>Type</th>
                    <th class="text-center">Qty</th>
                    <th>Issue Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($issues as $issue)
                <tr>
                    <td class="iss-item">{{ $issue->item?->name ?? 'Deleted Item' }}</td>
                    <td>{{ $issue->issued_to_name }}</td>
                    <td><span class="tpl-chip is-muted">{{ ucfirst($issue->issued_to_type) }}</span></td>
                    <td class="text-center">{{ $issue->quantity }}</td>
                    {{-- data-order keeps the date columns sorting chronologically. --}}
                    <td class="text-nowrap" data-order="{{ $issue->issue_date ? $issue->issue_date->timestamp : 0 }}">
                        {{ $issue->issue_date ? $issue->issue_date->format('d M, Y') : '—' }}
                    </td>
                    <td class="text-nowrap" data-order="{{ $issue->return_date ? $issue->return_date->timestamp : 0 }}">
                        {{ $issue->return_date ? $issue->return_date->format('d M, Y') : '—' }}
                    </td>
                    <td>
                        <span class="tpl-chip {{ $issue->status == 'issued' ? 'is-amber' : 'is-green' }}">
                            {{ ucfirst($issue->status) }}
                        </span>
                    </td>
                    <td class="text-right text-nowrap">
                        @if($issue->status == 'issued')
                            <form action="{{ route('school.inventory.issues.update', $issue) }}" method="POST" class="d-inline m-0"
                                  onsubmit="return confirm('Mark this item as returned?');">
                                @csrf @method('PUT')
                                <button type="submit" class="btn tpl-btn-ghost btn-sm">
                                    <i class="fas fa-undo mr-1"></i> Return
                                </button>
                            </form>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($issues->isEmpty())
            <div class="tpl-card no-hover mt-3">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-share-square"></i></div>
                    <div class="tpl-empty-title">Nothing issued yet</div>
                    <div class="tpl-empty-sub">Items you issue to staff, students or departments will be tracked here.</div>
                </div>
            </div>
        @endif
    </div>
</div>
@stop

@section('css')
<style>
    .iss-item { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#issues-table', {
        tplTitle: '<i class="fas fa-clipboard-list"></i> Issued Items Log',
        tplView: { key: 'school-inventory-issues' },
        columnDefs: [
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[4, 'desc']],
        language: { searchPlaceholder: 'Search issues…' }
    });

    // Only the recipient select matching the chosen type stays enabled, so a
    // single issued_to_id is submitted.
    function syncRecipient() {
        var type = $('#issued_to_type').val();
        $('.recipient-group').each(function () {
            var isActive = $(this).data('type') === type;
            $(this).toggle(isActive);
            $(this).find('.recipient-select').prop('disabled', !isActive);
        });
    }
    $('#issued_to_type').on('change', syncRecipient);
    syncRecipient();

    // Echo the selected item's available stock.
    var $item = $('#inventory_item_id'), $hint = $('#issue-stock-hint');

    function showStock() {
        var opt = $item.find('option:selected');
        var stock = opt.data('stock');
        if (stock === undefined || opt.val() === '') { $hint.text(''); return; }
        $hint.text('Available: ' + stock + ' ' + (opt.data('unit') || ''));
    }

    $item.on('change', showStock);
    showStock();
});
</script>
@stop
