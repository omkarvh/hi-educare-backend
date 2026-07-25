@extends('adminlte::page')

@section('title', 'Module Engagement Audit')

@section('content_header')
    <x-list.page-header title="Module Engagement Audit">
        <x-slot:actions>
            <a href="{{ route('superadmin.reports.engagement.export') }}" class="btn btn-success">
                <i class="fas fa-file-export mr-1"></i> Export Audit
            </a>
        </x-slot:actions>
    </x-list.page-header>
@stop

@section('content')
    <x-list.styles />
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap:.5rem;">
                    <h3 class="card-title text-uppercase small font-weight-bold mb-0"><i class="fas fa-medal mr-1"></i> Feature Adoption & Audit</h3>
                    <span class="badge badge-light border">Auditing {{ count($auditData) }} Institutions</span>
                </div>
                <div class="card-body p-3"> {{-- Added padding for DataTable filters --}}
                    <div class="table-responsive-md d-none d-md-block">
                        <table class="table table-hover table-striped mb-0" id="engagementTable">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Institution Name</th>
                                    <th class="text-center">Integration Score</th>
                                    <th>Status</th>
                                    <th class="text-center">Academic</th>
                                    <th class="text-center">Communication</th>
                                    <th class="text-center">Logistics</th>
                                    <th class="text-right pr-4">Recent Activity <small>(30d)</small></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($auditData as $data)
                                    <tr>
                                        <td class="align-middle text-muted small">{{ $loop->iteration }}.</td>
                                        <td class="align-middle">
                                            <span class="font-weight-bold text-dark d-block">{{ $data['school']->name }}</span>
                                            <small class="text-muted">{{ $data['school']->school_code }}</small>
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="knob-label font-weight-bold" style="font-size: 1.1rem;">
                                                {{ $data['score'] }}<small class="text-muted">/100</small>
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            @php
                                                $statusClass = [
                                                    'Deeply Integrated' => 'success',
                                                    'Active' => 'primary',
                                                    'Onboarding' => 'info',
                                                    'Basic' => 'secondary'
                                                ][$data['status']];
                                            @endphp
                                            <span class="badge badge-{{ $statusClass }} text-uppercase px-2 py-1" style="font-size: 10px;">
                                                {{ $data['status'] }}
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-pill badge-light border px-3" title="Exams + Homework">
                                                <i class="fas fa-graduation-cap mr-1 text-primary"></i> {{ $data['academic'] }}
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-pill badge-light border px-3" title="Notices + Broadcasts">
                                                <i class="fas fa-bullhorn mr-1 text-info"></i> {{ $data['communication'] }}
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-pill badge-light border px-3" title="Events + Library + Inventory">
                                                <i class="fas fa-box-open mr-1 text-secondary"></i> {{ $data['logistics'] }}
                                            </span>
                                        </td>
                                        <td class="align-middle text-right pr-4">
                                            @if($data['recent_activity'] > 10)
                                                <span class="text-success font-weight-bold"><i class="fas fa-arrow-up mr-1 text-xs"></i> High</span>
                                            @elseif($data['recent_activity'] > 0)
                                                <span class="text-primary font-weight-bold">Steady</span>
                                            @else
                                                <span class="text-danger font-weight-bold"><i class="fas fa-minus-circle mr-1 text-xs"></i> Dormant</span>
                                            @endif
                                            <br>
                                            <small class="text-muted">{{ $data['recent_activity'] }} actions</small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            No engagement data found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile cards --}}
                    <div class="d-md-none">
                        @forelse($auditData as $data)
                            @php $statusClass = ['Deeply Integrated'=>'success','Active'=>'primary','Onboarding'=>'info','Basic'=>'secondary'][$data['status']] ?? 'secondary'; @endphp
                            <div class="ls-card">
                                <div class="ls-card-head">
                                    <div class="ls-card-titlewrap">
                                        <span class="ls-card-title">{{ $data['school']->name }}</span>
                                        <span class="ls-card-sub">{{ $data['school']->school_code }}</span>
                                    </div>
                                    <span class="badge badge-{{ $statusClass }} text-uppercase">{{ $data['status'] }}</span>
                                </div>
                                <div class="ls-card-meta">
                                    <div><span class="ls-card-label">Integration Score</span><span class="ls-card-value">{{ $data['score'] }}/100</span></div>
                                    <div>
                                        <span class="ls-card-label">Recent Activity (30d)</span>
                                        <span class="ls-card-value">
                                            @if($data['recent_activity'] > 10) High @elseif($data['recent_activity'] > 0) Steady @else Dormant @endif · {{ $data['recent_activity'] }} actions
                                        </span>
                                    </div>
                                    <div><span class="ls-card-label">Academic</span><span class="ls-card-value">{{ $data['academic'] }}</span></div>
                                    <div><span class="ls-card-label">Communication</span><span class="ls-card-value">{{ $data['communication'] }}</span></div>
                                    <div><span class="ls-card-label">Logistics</span><span class="ls-card-value">{{ $data['logistics'] }}</span></div>
                                </div>
                            </div>
                        @empty
                            <div class="ls-empty">No engagement data found.</div>
                        @endforelse
                    </div>
                </div>
                <div class="card-footer bg-white border-top">
                    <div class="row text-center">
                        <div class="col-6 col-md-3 mb-3 mb-md-0 border-md-right">
                            <div class="description-block">
                                <h5 class="description-header text-success">{{ $auditData->where('status', 'Deeply Integrated')->count() }}</h5>
                                <span class="description-text text-uppercase small">Power Users</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3 mb-md-0 border-md-right">
                            <div class="description-block">
                                <h5 class="description-header text-primary">{{ $auditData->where('status', 'Active')->count() }}</h5>
                                <span class="description-text text-uppercase small">Active Schools</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3 mb-md-0 border-md-right">
                            <div class="description-block">
                                <h5 class="description-header text-info">{{ $auditData->where('status', 'Onboarding')->count() }}</h5>
                                <span class="description-text text-uppercase small">In Onboarding</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3 mb-md-0">
                            <div class="description-block">
                                <h5 class="description-header text-danger">{{ $auditData->where('status', 'Basic')->count() }}</h5>
                                <span class="description-text text-uppercase small">Risk of Churn</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    .knob-label { color: #333; line-height: 1; }
    #engagementTable_filter { float: right; }
    .dataTables_paginate { float: right; }
    @media (min-width: 768px) { .border-md-right { border-right: 1px solid #dee2e6; } }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#engagementTable').DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "order": [[ 2, "desc" ]], // Sort by Integration Score by default
            "pageLength": 25,
            "language": {
                "search": "Search Audit:",
                "paginate": {
                    "next": "Next",
                    "previous": "Prev"
                }
            }
        });
    });
</script>
@stop
