@extends('adminlte::page')

@section('title', 'QR Attendance Report')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-chart-bar mr-2"></i> QR Attendance Report</h3>
        <small class="text-muted">Every scan recorded at the QR attendance station</small>
    </div>
    <div class="d-flex" style="gap:8px;">
        @can('qr_attendance.audit')
            <a href="{{ route('school.qr-attendance.audit') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-shield-alt mr-1"></i> Scan Audit Log
            </a>
        @endcan
        <a href="{{ route('school.qr-attendance.report.export', request()->query()) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
    </div>
</div>
@stop

@section('content')
    {{-- Summary tiles --}}
    @php
        $cards = [
            ['Total Scans', $summary['total'], 'is-blue', 'fa-qrcode'],
            ['Students', $summary['students'], 'is-violet', 'fa-user-graduate'],
            ['Staff', $summary['staff'], 'is-gray', 'fa-user-tie'],
            ['Present', $summary['present'], 'is-green', 'fa-check'],
            ['Late', $summary['late'], 'is-amber', 'fa-clock'],
            ['In & Out', $summary['complete'], 'is-blue', 'fa-sign-out-alt'],
        ];
    @endphp
    <div class="qr-stats mb-3">
        @foreach ($cards as [$label, $value, $tone, $icon])
            <div class="tpl-card no-hover qr-stat">
                <div class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></div>
                <div class="qr-stat-text">
                    <div class="qr-stat-value">{{ number_format($value) }}</div>
                    <div class="qr-stat-label">{{ $label }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="tpl-card no-hover tpl-form tpl-filter mb-3">
        <div class="tpl-card-body">
            <form method="GET" action="{{ route('school.qr-attendance.report') }}" class="form-row align-items-end">
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>From</label>
                    <input type="date" name="date_from" value="{{ $from }}" class="form-control">
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>To</label>
                    <input type="date" name="date_to" value="{{ $to }}" class="form-control">
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>All</option>
                        <option value="student" {{ $type === 'student' ? 'selected' : '' }}>Students</option>
                        <option value="staff" {{ $type === 'staff' ? 'selected' : '' }}>Staff</option>
                    </select>
                </div>
                <div class="form-group col-6 col-md-2 mb-2">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">Any</option>
                        @foreach (['Present', 'Late', 'Half Day', 'Absent'] as $st)
                            <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-12 col-md-2 mb-2">
                    <label>Search</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Name / ID" class="form-control">
                </div>
                <div class="form-group col-12 col-md-2 mb-2 d-flex" style="gap:8px;">
                    <button type="submit" class="btn tpl-btn-primary flex-grow-1"><i class="fas fa-filter mr-1"></i> Filter</button>
                    {{-- $from/$to always come back populated, so key this off the actual request. --}}
                    @if (request()->hasAny(['date_from', 'date_to', 'type', 'status', 'search']))
                        <a href="{{ route('school.qr-attendance.report') }}" class="btn tpl-btn-ghost" title="Clear filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Results --}}
    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-list"></i> Scan Records</h5>
            <span class="tpl-chip is-muted">{{ number_format($rows->total()) }} {{ Str::plural('record', $rows->total()) }}</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>@term('class') / Designation</th>
                        <th>Adm / Staff ID</th>
                        <th>In</th>
                        <th>Out</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r['date'] }}</td>
                            <td class="qr-rep-name">{{ $r['name'] }}</td>
                            <td>
                                <span class="tpl-chip {{ $r['type'] === 'Student' ? 'is-indigo' : 'is-violet' }}">{{ $r['type'] }}</span>
                            </td>
                            <td>{{ $r['detail'] }}</td>
                            <td>{{ $r['code'] }}</td>
                            <td class="text-nowrap">{{ $r['in'] ?? '—' }}</td>
                            <td class="text-nowrap">{{ $r['out'] ?? '—' }}</td>
                            <td class="text-nowrap">{{ $r['duration'] ?: '—' }}</td>
                            <td>
                                @php
                                    $sc = [
                                        'Present' => 'is-green',
                                        'Late' => 'is-amber',
                                        'Half Day' => 'is-blue',
                                        'Absent' => 'is-red',
                                    ][$r['status']] ?? 'is-muted';
                                @endphp
                                <span class="tpl-chip {{ $sc }}">{{ $r['status'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-0">
                                <div class="tpl-empty">
                                    <div class="tpl-empty-ico"><i class="fas fa-qrcode"></i></div>
                                    <div class="tpl-empty-title">No QR attendance records</div>
                                    <div class="tpl-empty-sub">Nothing matched the selected filters. Try widening the date range.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($rows->hasPages())
            <div class="tpl-card-foot justify-content-between">
                <small class="text-muted">
                    Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ number_format($rows->total()) }}
                </small>
                {{-- The paginator is built with the query string already attached. --}}
                <div>{{ $rows->links() }}</div>
            </div>
        @endif
    </div>
@stop

@section('css')
<style>
    /* Summary tiles: soft cards that wrap, rather than six saturated blocks. */
    .qr-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 12px;
    }
    .qr-stat { display: flex; align-items: center; gap: 12px; padding: 14px 16px; }
    .qr-stat-text { min-width: 0; }
    .qr-stat-value { font-size: 1.4rem; font-weight: 700; color: var(--tpl-text); line-height: 1.1; }
    .qr-stat-label { font-size: 12px; color: var(--tpl-text-3); }

    .qr-rep-name { font-weight: 600; color: var(--tpl-text); }

    /* Keep pagination compact inside the card foot. */
    .tpl-card-foot .pagination { margin: 0; }
</style>
@stop
