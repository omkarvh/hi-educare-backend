@extends('adminlte::page')

@section('title', 'Live Classes')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="font-weight-bold">Live Classes</h3>
            <p class="text-muted mb-0">Join interactive live classrooms and track upcoming schedules for {{ $student->user->name }}</p>
        </div>
    </div>
@stop

@section('content')
    @include('school.partials._alerts')

    {{-- Tabs Toggle --}}
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-body p-2 bg-light d-flex justify-content-between align-items-center" style="border-radius: 8px;">
            <ul class="nav nav-pills" id="live-class-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="list-tab" data-toggle="pill" href="#list-view" role="tab" aria-controls="list-view" aria-selected="true">
                        <i class="fas fa-list mr-2"></i> List View
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="calendar-tab" data-toggle="pill" href="#calendar-view" role="tab" aria-controls="calendar-view" aria-selected="false">
                        <i class="fas fa-calendar-alt mr-2"></i> Calendar View
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="tab-content" id="live-class-tab-content">
        {{-- List View Tab Pane --}}
        <div class="tab-pane fade show active" id="list-view" role="tabpanel" aria-labelledby="list-tab">
            {{-- Upcoming Classes --}}
            <div class="card mb-4 shadow-sm border-0">
                <div class="card-header bg-success py-3">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-video mr-2"></i> Active & Scheduled Classes
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0 align-middle">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="border-0">Title</th>
                                    <th class="border-0">@term('subject')</th>
                                    <th class="border-0">Teacher</th>
                                    <th class="border-0">Start Date & Time</th>
                                    <th class="border-0">Duration</th>
                                    <th class="border-0">Status</th>
                                    <th class="border-0 text-right pr-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($upcoming_classes as $class)
                                    <tr>
                                        <td class="font-weight-bold text-dark">{{ $class->title }}</td>
                                        <td>{{ optional($class->subject)->name ?? 'N/A' }}</td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-tie text-muted mr-2"></i>
                                                <span>{{ optional(optional($class->staff)->user)->name ?? 'Unassigned' }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ $class->start_time->format('d M Y, h:i A') }}</div>
                                            <small class="text-muted">
                                                @if($class->start_time->isFuture())
                                                    Starting {{ $class->start_time->diffForHumans() }}
                                                @else
                                                    Scheduled for {{ $class->start_time->diffForHumans() }}
                                                @endif
                                            </small>
                                        </td>
                                        <td><strong>{{ $class->duration_minutes }}</strong> min</td>
                                        <td>
                                            @if($class->isLive())
                                                <span class="badge badge-danger badge-live px-2 py-1 blink-effect">
                                                    <i class="fas fa-video mr-1"></i> LIVE NOW
                                                </span>
                                            @elseif($class->isEnded())
                                                <span class="badge badge-secondary px-2 py-1">
                                                    <i class="fas fa-check mr-1"></i> Ended
                                                </span>
                                            @else
                                                <span class="badge badge-primary px-2 py-1">
                                                    <i class="fas fa-clock mr-1"></i> Scheduled
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-right pr-4">
                                            @if($class->provider === 'jitsi')
                                                @if($class->isLive())
                                                    <a href="{{ route('parent.study-center.live-classes.room', $class) }}" class="btn btn-sm btn-danger font-weight-bold px-3">
                                                        <i class="fas fa-sign-in-alt mr-1"></i> Join Class
                                                    </a>
                                                @else
                                                    <button class="btn btn-sm btn-secondary disabled font-weight-bold px-3" disabled>
                                                        <i class="fas fa-lock mr-1"></i> Locked
                                                    </button>
                                                @endif
                                            @else
                                                @if($class->meeting_link)
                                                    <a href="{{ $class->meeting_link }}" target="_blank" class="btn btn-sm btn-success px-3">
                                                        <i class="fas fa-external-link-alt mr-1"></i> Join External
                                                    </a>
                                                @else
                                                    <span class="text-muted">No Link</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="fas fa-video-slash fa-2x mb-2 d-block"></i>
                                            No active or scheduled classes found for your child.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Past Classes Archive --}}
            <div class="card shadow-sm border-0">
                <div class="card-header bg-secondary py-3">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-history mr-2"></i> Past Classes Archive
                    </h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0 align-middle">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="border-0">Title</th>
                                    <th class="border-0">@term('subject')</th>
                                    <th class="border-0">Teacher</th>
                                    <th class="border-0">Date & Time</th>
                                    <th class="border-0">Duration</th>
                                    <th class="border-0">Recording</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($past_classes as $class)
                                    <tr>
                                        <td class="font-weight-bold text-dark">{{ $class->title }}</td>
                                        <td>{{ optional($class->subject)->name ?? 'N/A' }}</td>
                                        <td>{{ optional(optional($class->staff)->user)->name ?? 'Unassigned' }}</td>
                                        <td>{{ $class->start_time->format('d M Y, h:i A') }}</td>
                                        <td><strong>{{ $class->duration_minutes }}</strong> min</td>
                                        <td>
                                            @if($class->recording_link)
                                                <a href="{{ $class->recording_link }}" target="_blank" class="btn btn-xs btn-outline-info">
                                                    <i class="fas fa-play-circle mr-1"></i> View Recording
                                                </a>
                                            @else
                                                <span class="text-muted">Not Available</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fas fa-archive fa-2x mb-2 d-block"></i>
                                            No past classes archived.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 py-3">
                    <div class="d-flex justify-content-end">
                        {{ $past_classes->links() }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Calendar View Tab Pane --}}
        <div class="tab-pane fade" id="calendar-view" role="tabpanel" aria-labelledby="calendar-tab">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary py-3">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-calendar-alt mr-2"></i> Class Calendar
                    </h3>
                </div>
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
<style>
.blink-effect {
    animation: blinker 1.5s linear infinite;
}
@keyframes blinker {
    50% { opacity: 0.3; }
}
.badge-live {
    background-color: #dc3545;
    color: white;
}
.align-middle td {
    vertical-align: middle !important;
}
#calendar {
    font-family: inherit;
}
.fc-event {
    cursor: pointer;
    padding: 2px 4px;
}
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 600,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: "{{ route('parent.study-center.live-classes.events') }}",
        eventClick: function(info) {
            var props = info.event.extendedProps;
            var content = '<div class="text-left">' +
                          '<p class="mb-1"><strong>Teacher:</strong> ' + props.teacher_name + '</p>' +
                          '<p class="mb-1"><strong>Duration:</strong> ' + props.duration + '</p>' +
                          '<p class="mb-1"><strong>Status:</strong> <span class="badge badge-' + 
                          (props.status === 'live' ? 'danger' : (props.status === 'ended' ? 'secondary' : 'primary')) + '">' + props.status + '</span></p>' +
                          '</div>';

            var showConfirm = false;
            var confirmText = '';
            var confirmUrl = '';

            if (props.provider === 'jitsi') {
                if (props.status === 'live') {
                    showConfirm = true;
                    confirmText = '<i class="fas fa-sign-in-alt mr-1"></i> Join Class';
                    confirmUrl = props.room_url;
                }
            } else {
                if (props.meeting_link) {
                    showConfirm = true;
                    confirmText = '<i class="fas fa-external-link-alt mr-1"></i> Join External';
                    confirmUrl = props.meeting_link;
                }
            }

            Swal.fire({
                title: info.event.title,
                html: content,
                showCancelButton: true,
                showConfirmButton: showConfirm,
                confirmButtonText: confirmText,
                confirmButtonColor: '#28a745',
                cancelButtonText: 'Close',
            }).then((result) => {
                if (result.isConfirmed) {
                    if (props.provider === 'jitsi') {
                        window.location.href = confirmUrl;
                    } else {
                        window.open(confirmUrl, '_blank');
                    }
                }
            });
        }
    });

    $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
        if (e.target.id === 'calendar-tab') {
            calendar.render();
            calendar.updateSize();
        }
    });
});
</script>
@stop