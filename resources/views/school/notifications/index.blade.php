@extends('adminlte::page')

@section('title', 'System Notifications')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1>System Notifications</h1>
    </div>
    <div class="col-sm-6 text-right">
        @if($notifications->where('read_at', null)->count() > 0)
        <form action="{{ route('school.notifications.mark-all-read') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-check-double mr-1"></i> Mark All as Read
            </button>
        </form>
        @endif
    </div>
</div>
@stop

@section('content')

{{-- Actionable pending leave approvals — kept in sync with the topbar bell so
     "View All Notifications" doesn't hide the leaves the bell surfaced. --}}
@if(($pendingLeaveCount ?? 0) > 0)
<a href="{{ route('school.approve-leave.index') }}" class="text-decoration-none">
    <div class="callout callout-danger d-flex align-items-center shadow-sm bg-white mb-3">
        <div class="mr-3">
            <span class="d-inline-flex align-items-center justify-content-center bg-danger text-white rounded-circle" style="width:44px;height:44px;">
                <i class="fas fa-user-clock"></i>
            </span>
        </div>
        <div class="flex-grow-1">
            <h6 class="mb-0 text-dark font-weight-bold">{{ $pendingLeaveCount }} pending staff leave request{{ $pendingLeaveCount > 1 ? 's' : '' }} awaiting your approval</h6>
            <small class="text-muted">Review and approve or reject them in the Approve Leave workspace.</small>
        </div>
        <span class="btn btn-danger btn-sm ml-3"><i class="fas fa-arrow-right mr-1"></i> Review</span>
    </div>
</a>
@endif

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th style="width: 50px;" class="text-center">#</th>
                    <th>Notification</th>
                    <th style="width: 200px;">Time</th>
                    <th style="width: 150px;" class="text-center">Status</th>
                    <th style="width: 100px;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notifications as $notification)
                @php
                $data = $notification->data;
                $type = $data['type'] ?? 'default';
                $icon = \App\Models\NotificationType::getIcon($type);
                $isRead = !is_null($notification->read_at);
                @endphp
                <tr class="{{ $isRead ? 'text-muted' : 'table-warning font-weight-bold' }}">
                    <td class="text-center">
                        <i class="{{ $icon }} {{ $isRead ? 'text-secondary' : 'text-primary' }}"></i>
                    </td>
                    <td>
                        <div>{{ $data['title'] ?? 'Notification' }}</div>
                        <small class="text-muted">{{ $data['message'] ?? '' }}</small>
                        @if(isset($data['download_url']))
                        <div class="mt-1">
                            <a href="{{ $data['download_url'] }}" class="btn btn-xs btn-primary">
                                <i class="fas fa-download mr-1"></i> Download File
                            </a>
                        </div>
                        @endif
                        @if($type === 'student_leave_apply')
                        <div class="mt-1">
                            <a href="{{ route('school.approve-leave.index') }}" class="btn btn-xs btn-info">
                                <i class="fas fa-external-link-alt mr-1"></i> Review Request
                            </a>
                        </div>
                        @endif
                    </td>
                    <td>
                        <span title="{{ $notification->created_at }}">
                            {{ $notification->created_at->diffForHumans() }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if($isRead)
                        <span class="badge badge-secondary">Read</span>
                        @else
                        <span class="badge badge-warning">Unread</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!$isRead)
                        <form action="{{ route('school.notifications.mark-read', $notification->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-outline-secondary" title="Mark as Read">
                                <i class="fas fa-check"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5">
                        <i class="fas fa-bell-slash fa-3x text-light mb-3"></i>
                        <p class="text-muted">No notifications found.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($notifications->hasPages())
    <div class="card-footer clearfix">
        {{ $notifications->links() }}
    </div>
    @endif
</div>
@stop

@section('css')
<style>
    .table-warning {
        background-color: rgba(255, 193, 7, 0.05) !important;
    }
</style>
@stop