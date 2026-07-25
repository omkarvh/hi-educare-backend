@extends('adminlte::page')

@section('title', 'Approve Leave Requests')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('css')
<style>
    .alv-approve {
        background: var(--tpl-primary-soft);
        border: 1px solid var(--tpl-primary-border);
        color: var(--tpl-primary);
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .alv-approve:hover { background: var(--tpl-primary); color: #fff; }
    .alv-reject {
        background: #fff;
        border: 1px solid #fecaca;
        color: #dc2626;
        font-weight: 600;
        border-radius: var(--tpl-radius-sm);
    }
    .alv-reject:hover { background: #fef2f2; color: #b91c1c; }
</style>
@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'approve-leave'])
    @include('school.partials._alerts')

    @if($pendingRequests->isEmpty())
        <div class="tpl-card">
            <div class="tpl-card-body">
                <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-check-double"></i></div>
                <div class="tpl-empty-title">There are no pending leave requests.</div>
                </div>
            </div>
        </div>
    @else
    <table id="leave-requests-table" class="table tpl-table" style="width:100%">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Staff Name</th>
                <th>Leave Type</th>
                <th>Dates</th>
                <th class="text-center">Requested Days</th>
                <th class="text-center">Remaining Balance</th>
                <th>Reason</th>
                <th>Applied On</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($pendingRequests as $request)
            <tr>
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td>
                    <strong>{{ optional(optional($request->staff)->user)->name ?? 'Unknown Staff' }}</strong>
                    <br>
                    <small class="text-muted">
                        Designation: {{ optional($request->staff)->designation ?? 'N/A' }} |
                        Dept: {{ optional($request->staff)->department ?? 'N/A' }}
                    </small>
                </td>
                <td>
                    <strong>{{ optional($request->leaveType)->name ?? 'Deleted' }}</strong>
                    <br>
                    @if(optional($request->leaveType)->is_paid)
                        <span class="tpl-chip is-green">Paid</span>
                    @else
                        <span class="tpl-chip is-muted">Unpaid (LOP)</span>
                    @endif
                </td>
                <td data-order="{{ \Carbon\Carbon::parse($request->start_date)->timestamp }}">{{ \Carbon\Carbon::parse($request->start_date)->format('d M, Y') }} - {{ \Carbon\Carbon::parse($request->end_date)->format('d M, Y') }}</td>
                <td class="text-center align-middle font-weight-bold">
                    {{ $request->requested_days !== null ? number_format((float) $request->requested_days, 1) : 'Calculating' }}
                </td>
                <td class="text-center align-middle">
                    @if(optional($request->leaveType)->is_paid)
                        <span class="tpl-chip is-blue">{{ number_format((float) $request->remaining_balance, 1) }} Days</span>
                    @else
                        <span class="text-muted">N/A (Unpaid)</span>
                    @endif
                </td>
                <td class="align-middle">{{ $request->reason }}</td>
                <td class="align-middle" data-order="{{ $request->created_at->timestamp }}">{{ $request->created_at->format('d M, Y') }}</td>
                <td class="text-center align-middle text-nowrap">
                    <form action="{{ route('school.approve-leave.update', $request->id) }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" class="btn btn-sm alv-approve" onclick="return confirm('Are you sure you want to approve this request?')">
                            <i class="fas fa-check mr-1"></i>Approve
                        </button>
                    </form>
                    <form action="{{ route('school.approve-leave.update', $request->id) }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="btn btn-sm alv-reject ml-1" onclick="return confirm('Are you sure you want to reject this request?')">
                            <i class="fas fa-times mr-1"></i>Reject
                        </button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
@stop

@section('js')
<script>
$(document).ready(function() {
    if (!document.getElementById('leave-requests-table')) return;
    tplDataTable('#leave-requests-table', {
        tplTitle: '<i class="fas fa-check-double"></i> Pending Staff Leave Applications',
        columnDefs: [
            { targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }
        ],
        autoWidth: false,
        responsive: true,
        language: { searchPlaceholder: 'Search leave requests…' }
    });
});
</script>
@stop
