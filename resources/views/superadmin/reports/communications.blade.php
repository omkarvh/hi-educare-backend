@extends('adminlte::page')

@section('title', 'Communications Report')

@section('content_header')
    <h1>Global Communications Report</h1>
@stop

@section('content')
<x-list.styles />
<div class="row">
    <!-- Summary Cards -->
    <div class="col-md-3 col-sm-6 col-12 d-flex mb-3">
        <div class="info-box bg-success w-100 h-100">
            <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Sent</span>
                <span class="info-box-number">{{ number_format($summary['total_sent']) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 col-12 d-flex mb-3">
        <div class="info-box bg-danger w-100 h-100">
            <span class="info-box-icon"><i class="fas fa-times-circle"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Failed</span>
                <span class="info-box-number">{{ number_format($summary['total_failed']) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-sm-12 col-12 d-flex mb-3">
        <div class="info-box bg-info w-100 h-100">
            <span class="info-box-icon"><i class="fas fa-share-alt"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Breakdown by Channel</span>
                <span class="info-box-number">
                    @foreach($summary['channels'] as $channel => $count)
                        <span class="badge badge-light mr-1">{{ strtoupper($channel) }}: {{ number_format($count) }}</span>
                    @endforeach
                    @if(empty($summary['channels']))
                        No data
                    @endif
                </span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Filter Communications</h3>
        <div class="card-tools">
            <a href="{{ route('superadmin.reports.communications.export', request()->all()) }}" class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('superadmin.reports.communications') }}">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>School</label>
                        <select name="school_id" class="form-control select2">
                            <option value="">All Schools</option>
                            @foreach($schools as $school)
                                <option value="{{ $school->id }}" {{ request('school_id') == $school->id ? 'selected' : '' }}>
                                    {{ $school->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Channel</label>
                        <select name="channel" class="form-control">
                            <option value="">All Channels</option>
                            <option value="sms" {{ request('channel') == 'sms' ? 'selected' : '' }}>SMS</option>
                            <option value="whatsapp" {{ request('channel') == 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                            <option value="push" {{ request('channel') == 'push' ? 'selected' : '' }}>Push Notification</option>
                            <option value="email" {{ request('channel') == 'email' ? 'selected' : '' }}>Email</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                            <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Date Range (Start)</label>
                        <input type="date" name="start_date" class="form-control" value="{{ request('start_date', \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d')) }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group">
                        <label>Date Range (End)</label>
                        <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-9">
                    <div class="form-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by recipient, subject or message..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-filter"></i> Apply Filters</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        {{-- Desktop table --}}
        <div class="table-responsive-md d-none d-md-block">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>School</th>
                        <th>Channel</th>
                        <th>Recipient</th>
                        <th>Status</th>
                        <th>Subject / Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('M d, Y h:i A') }}</td>
                        <td>{{ $log->school->name ?? 'Platform' }}</td>
                        <td><span class="badge badge-info">{{ strtoupper($log->channel) }}</span></td>
                        <td>{{ $log->recipient_email }}</td>
                        <td>
                            @if($log->status === 'sent')
                                <span class="badge badge-success">Sent</span>
                            @elseif($log->status === 'failed')
                                <span class="badge badge-danger">Failed</span>
                            @else
                                <span class="badge badge-warning">{{ ucfirst($log->status) }}</span>
                            @endif
                        </td>
                        <td>
                            <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                @if($log->status === 'failed' && $log->reason)
                                    <span class="text-danger" title="{{ $log->reason }}"><i class="fas fa-exclamation-triangle"></i> {{ $log->reason }}</span>
                                @else
                                    <span title="{{ $log->subject }}">{{ $log->subject ?? 'N/A' }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#modal-log-{{ $log->id }}">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">No communication logs found for the selected criteria.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <div class="d-md-none px-3 pt-3">
            @forelse($logs as $log)
                @php
                    $statusBadge = $log->status === 'sent' ? ['success','Sent']
                        : ($log->status === 'failed' ? ['danger','Failed'] : ['warning', ucfirst($log->status)]);
                    $isFailReason = $log->status === 'failed' && $log->reason;
                @endphp
                <div class="ls-card">
                    <div class="ls-card-head">
                        <div class="ls-card-titlewrap">
                            <span class="ls-card-title">{{ $log->recipient_email }}</span>
                            <span class="ls-card-sub">{{ $log->school->name ?? 'Platform' }} · {{ $log->created_at->format('M d, Y h:i A') }}</span>
                        </div>
                        <span class="badge badge-{{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                    </div>
                    <div class="ls-card-meta">
                        <div><span class="ls-card-label">Channel</span><span class="ls-card-value"><span class="badge badge-info">{{ strtoupper($log->channel) }}</span></span></div>
                        <div><span class="ls-card-label">Date</span><span class="ls-card-value">{{ $log->created_at->format('M d, Y') }}</span></div>
                        <div class="full">
                            <span class="ls-card-label">{{ $isFailReason ? 'Reason' : 'Subject' }}</span>
                            <span class="ls-card-value {{ $isFailReason ? 'text-danger' : '' }}">{{ $isFailReason ? $log->reason : ($log->subject ?? 'N/A') }}</span>
                        </div>
                    </div>
                    <div class="ls-card-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-block" data-toggle="modal" data-target="#modal-log-{{ $log->id }}">
                            <i class="fas fa-eye mr-1"></i> View details
                        </button>
                    </div>
                </div>
            @empty
                <div class="ls-empty">No communication logs found for the selected criteria.</div>
            @endforelse
        </div>
    </div>

    {{-- Shared detail modals (rendered outside the hidden desktop container so they also open from mobile cards) --}}
    @foreach($logs as $log)
        <div class="modal fade" id="modal-log-{{ $log->id }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Log Details</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <dl class="row">
                            <dt class="col-sm-4">Date</dt>
                            <dd class="col-sm-8">{{ $log->created_at->format('M d, Y h:i A') }}</dd>

                            <dt class="col-sm-4">School</dt>
                            <dd class="col-sm-8">{{ $log->school->name ?? 'Platform' }}</dd>

                            <dt class="col-sm-4">Channel</dt>
                            <dd class="col-sm-8">{{ strtoupper($log->channel) }}</dd>

                            <dt class="col-sm-4">Recipient</dt>
                            <dd class="col-sm-8">{{ $log->recipient_email }}</dd>

                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8">{{ ucfirst($log->status) }}</dd>

                            @if($log->reason)
                            <dt class="col-sm-4 text-danger">Reason</dt>
                            <dd class="col-sm-8 text-danger">{{ $log->reason }}</dd>
                            @endif

                            <dt class="col-sm-4">Notification Class</dt>
                            <dd class="col-sm-8" style="word-break: break-all;"><code>{{ $log->notification_class }}</code></dd>

                            <dt class="col-sm-4">Subject</dt>
                            <dd class="col-sm-8">{{ $log->subject ?? 'N/A' }}</dd>

                            <dt class="col-sm-12 mt-3">Message Content</dt>
                            <dd class="col-sm-12">
                                <div class="p-2 bg-light border rounded" style="white-space: pre-wrap;">{{ $log->message_content }}</div>
                            </dd>
                        </dl>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="card-footer">
        {{ $logs->links() }}
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        if($.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap4'
            });
        }
    });
</script>
@stop
