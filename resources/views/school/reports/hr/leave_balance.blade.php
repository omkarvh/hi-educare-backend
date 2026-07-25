@extends('adminlte::page')
@section('title', 'Leave Balance Report')

@section('content_header')
    <x-reports.quick-menu />
    <h3>Leave Balance Report</h3>
@stop

@section('content')
<div class="card card-outline card-navy">
    <div class="card-header">
        <h3 class="card-title">Leave Allocations & Balances Register (Session: {{ $currentSession?->name ?? 'N/A' }})</h3>
    </div>
    <div class="card-body">
        @if(!$reportData || empty($reportData['staff']))
            <p class="text-center text-muted">No staff members found.</p>
        @else
            <div class="accordion" id="leaveBalanceAccordion">
                @foreach($reportData['staff'] as $index => $member)
                    @php
                        $memberBalances = $reportData['balances'][$member->id] ?? collect();
                    @endphp
                    <div class="card card-outline card-info mb-2">
                        <div class="card-header p-2" id="heading-{{ $member->id }}" style="cursor: pointer;" data-toggle="collapse" data-target="#collapse-{{ $member->id }}" aria-expanded="false" aria-controls="collapse-{{ $member->id }}">
                            <div class="d-flex align-items-center justify-content-between">
                                <h6 class="mb-0 font-weight-bold">
                                    <i class="fas fa-user-circle text-info mr-2"></i>{{ $member->user->name }}
                                    <span class="badge badge-light ml-2 font-weight-normal text-muted">ID: {{ $member->staff_id_card }} | {{ $member->designation }}</span>
                                </h6>
                                <span class="text-info font-weight-bold" style="font-size: 0.85rem;"><i class="fas fa-chevron-down"></i> View Details</span>
                            </div>
                        </div>

                        <div id="collapse-{{ $member->id }}" class="collapse" aria-labelledby="heading-{{ $member->id }}" data-parent="#leaveBalanceAccordion">
                            <div class="card-body p-0">
                                <table class="table table-sm table-striped mb-0">
                                    <thead>
                                        <tr class="bg-light">
                                            <th>Leave Type</th>
                                            <th class="text-center">Yearly Quota</th>
                                            <th class="text-center">Carried Forward</th>
                                            <th class="text-center">Total Allocated</th>
                                            <th class="text-center text-success">Approved / Used</th>
                                            <th class="text-center text-warning">Pending Approval</th>
                                            <th class="text-center text-danger font-weight-bold">Remaining Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($memberBalances as $balance)
                                            <tr>
                                                <td class="align-middle pl-3"><strong>{{ $balance['leave_type']->name }}</strong></td>
                                                <td class="align-middle text-center">{{ number_format($balance['allocation']->allocated_days, 1) }}</td>
                                                <td class="align-middle text-center">{{ number_format($balance['allocation']->carried_forward_days, 1) }}</td>
                                                <td class="align-middle text-center font-weight-bold">{{ number_format($balance['total_allocated'], 1) }}</td>
                                                <td class="align-middle text-center text-success font-weight-bold">{{ number_format($balance['used_days'], 1) }}</td>
                                                <td class="align-middle text-center text-warning font-weight-bold">{{ number_format($balance['pending_approval_days'], 1) }}</td>
                                                <td class="align-middle text-center text-danger font-weight-bold" style="font-size: 1.05rem;">{{ number_format($balance['remaining'], 1) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted">No active leave allocations found.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@stop
