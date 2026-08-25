@extends('adminlte::page')

@section('title', 'Chat Reports')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0" style="font-size:1.4rem;">
            <a href="{{ route('school.chat.index') }}" class="text-muted mr-1"><i class="fas fa-arrow-left"></i></a>
            Reported Messages
        </h1>
        <div class="btn-group btn-group-sm">
            @foreach (['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $key => $label)
                <a href="{{ route('school.chat.reports', ['status' => $key]) }}"
                   class="btn {{ $status === $key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
@stop

@section('content')
    @include('school.chat._flash')

    <div class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr>
                        <th>Reported message</th>
                        <th>Sender</th>
                        <th>Reported by</th>
                        <th>Reason</th>
                        <th>When</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td style="max-width:280px;">
                                @if ($report->message)
                                    <div class="text-truncate">
                                        {{ $report->message->trashed() ? '(removed) ' : '' }}{{ \Illuminate\Support\Str::limit($report->message->body ?? ($report->message->attachment_name ? '📎 '.$report->message->attachment_name : '—'), 80) }}
                                    </div>
                                    <a href="{{ route('school.chat.show', $report->message->thread_id) }}" class="small">
                                        View conversation →
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $report->message?->sender->name ?? '—' }}</td>
                            <td>{{ $report->reporter->name ?? '—' }}</td>
                            <td style="max-width:200px;" class="text-truncate">{{ $report->reason ?: '—' }}</td>
                            <td><small>{{ $report->created_at->diffForHumans() }}</small></td>
                            <td class="text-right" style="white-space:nowrap;">
                                @if ($report->status === 'open')
                                    <form method="POST" action="{{ route('school.chat.reports.resolve', $report) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="action" value="resolved">
                                        <input type="hidden" name="remove_message" value="1">
                                        <button class="btn btn-xs btn-outline-danger"
                                                onclick="return confirm('Resolve this report AND remove the message from the apps?');">
                                            Resolve &amp; remove
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('school.chat.reports.resolve', $report) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="action" value="resolved">
                                        <button class="btn btn-xs btn-outline-success">Resolve</button>
                                    </form>
                                    <form method="POST" action="{{ route('school.chat.reports.resolve', $report) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="action" value="dismissed">
                                        <button class="btn btn-xs btn-outline-secondary">Dismiss</button>
                                    </form>
                                @else
                                    <span class="badge badge-{{ $report->status === 'resolved' ? 'success' : 'secondary' }}">{{ ucfirst($report->status) }}</span>
                                    @if ($report->handler)
                                        <small class="text-muted d-block">by {{ $report->handler->name }}</small>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No {{ $status }} reports.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reports->hasPages())
            <div class="card-footer py-2">{{ $reports->links() }}</div>
        @endif
    </div>
@stop
