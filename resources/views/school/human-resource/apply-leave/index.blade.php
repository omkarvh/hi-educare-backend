@extends('adminlte::page')
@section('title', 'My Leave Requests')
@section('content_header')@stop
@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'apply-leave'])
    @include('school.partials._alerts')
    <div class="tpl-card">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-plane-departure"></i> My Leave Requests</div>
            <a href="{{ route('school.apply-leave.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Apply For Leave</a>
        </div>
        <div class="tpl-card-body">
            @if($leaveRequests->isEmpty())
                <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-plane-departure"></i></div>
                <div class="tpl-empty-title">You have not applied for any leave yet.</div>
                </div>
            @else
            <table class="table tpl-table tpl-table-stack" style="width:100%">
                <thead>
                    <tr>
                        <th class="tpl-td-num">#</th>
                        <th>Leave Type</th>
                        <th>Dates</th>
                        <th class="text-center">Requested Days</th>
                        <th>Reason</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($leaveRequests as $request)
                    <tr>
                        <td class="tpl-td-num">{{ $loop->iteration }}</td>
                        <td class="tpl-cell-primary" data-th="Leave Type">
                            <strong>{{ optional($request->leaveType)->name ?? 'Deleted' }}</strong>
                            @if(optional($request->leaveType)->is_paid)
                                <span class="tpl-chip is-green ml-1">Paid</span>
                            @else
                                <span class="tpl-chip is-muted ml-1">Unpaid (LOP)</span>
                            @endif
                        </td>
                        <td data-th="Dates">{{ \Carbon\Carbon::parse($request->start_date)->format('d M, Y') }} - {{ \Carbon\Carbon::parse($request->end_date)->format('d M, Y') }}</td>
                        <td class="text-center align-middle font-weight-bold" data-th="Requested Days">
                            {{ $request->requested_days !== null ? number_format((float) $request->requested_days, 1) : 'Calculating' }}
                        </td>
                        <td class="align-middle" data-th="Reason">{{ $request->reason }}</td>
                        <td class="text-center align-middle" data-th="Status">
                            @if($request->status === 'approved')
                                <span class="tpl-chip is-green"><i class="fas fa-check-circle mr-1"></i>Approved</span>
                            @elseif($request->status === 'rejected')
                                <span class="tpl-chip is-red"><i class="fas fa-times-circle mr-1"></i>Rejected</span>
                            @else
                                <span class="tpl-chip is-amber"><i class="fas fa-hourglass-half mr-1"></i>Pending</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
@stop
