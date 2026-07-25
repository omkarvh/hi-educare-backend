@extends('adminlte::page')

@section('title', 'Audit Trail')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Audit Trail</h3>
        <small class="text-muted">Every change made in your school, recorded automatically</small>
    </div>
    @can('system.audit_trail.clear')
    <div class="tpl-head-actions">
        <form action="{{ route('school.audit-trail.clear') }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Clear all audit logs for your school? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn tpl-btn-ghost audit-clear-btn">
                <i class="fas fa-trash mr-1"></i> Clear Logs
            </button>
        </form>
    </div>
    @endcan
</div>
@stop

@section('content')
@php $retentionDays = (int) config('audit.retention_days', 90); @endphp

{{-- Retention notice — schools are non-technical: say clearly that
     cleanup is automatic and nothing needs to be managed by them. --}}
<div class="tpl-banner mb-3">
    <i class="fas fa-broom"></i>
    <strong>Automatic cleanup is on.</strong>
    Every change in your school is recorded here, and the system automatically removes
    entries older than <strong>{{ $retentionDays }} days</strong> each night —
    you never need to clear logs manually.
</div>

{{-- No manual card wrapper: tplDataTable()'s dom builds the tpl-card
     (title head + toolbar + table + footer) around the bare table. --}}
<div>
    <table id="audit-table" class="table">
        <thead>
            <tr>
                <th>User</th>
                <th>Activity</th>
                <th>Platform</th>
                <th>Event Details</th>
                <th>Date &amp; Time</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#audit-table', {
            tplTitle: '<i class="fas fa-history"></i> System Activity Logs',
            processing: true,
            serverSide: true,
            ajax: "{{ route('school.audit-trail.index') }}",
            columns: [{
                    data: 'user',
                    name: 'user.name'
                },
                {
                    data: 'event',
                    name: 'event'
                },
                {
                    data: 'platform',
                    name: 'platform',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'message',
                    name: 'message',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'created_at',
                    name: 'created_at'
                }
            ],
            order: [
                [4, 'desc']
            ],
            language: {
                searchPlaceholder: 'Search activity…',
                emptyTable: "No activity recorded yet. Changes made in your school will appear here."
            }
        });
    });
</script>
@stop

@section('css')
<style>
    /* Layout only — colors come from the global tpl theme (css/tpl-theme.css). */
    .audit-clear-btn { color: var(--tpl-red) !important; }
    .audit-clear-btn:hover { background: var(--tpl-red-soft); border-color: var(--tpl-red); }

    /* Table layout: keep meta columns tight, let details take the space */
    #audit-table th:nth-child(1) { min-width: 110px; }
    #audit-table th:nth-child(2) { width: 90px; }
    #audit-table th:nth-child(3) { width: 80px; }
    #audit-table th:nth-child(5) { min-width: 150px; }
    #audit-table td:nth-child(5) { white-space: nowrap; font-size: 13px; color: var(--tpl-text-3); }
    #audit-table td { vertical-align: top; }

    .audit-message-main { font-size: 14px; }

    .audit-changes-list {
        font-size: 0.9em;
        color: var(--tpl-text-2);
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-divider);
        padding: 7px 12px;
        border-radius: 6px;
        margin-top: 6px;
    }
    .audit-changes-list li { padding: 2px 0; }
    .audit-changes-list .audit-value {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 4px;
        padding: 0 5px;
        word-break: break-all;
    }

    .badge-secondary {
        background-color: #6c757d;
        color: #fff;
    }
</style>
@stop
