@extends('adminlte::page')

@section('title', 'Parent Dashboard')

{{-- 1. ENABLE THE FULLCALENDAR PLUGIN --}}
@section('plugins.FullCalendar', true)

@section('content_header')
    <h1>Dashboard</h1>
@stop

@section('css')
<style>
    /* Custom Calendar Event Styling */
    .fc-event-custom {
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.1s;
        border: 1px solid transparent;
        display: flex;
        align-items: center;
        gap: 5px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .fc-event-custom:hover {
        transform: scale(1.02);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .fc-event-attendance {
        display: inline-flex;
        justify-content: center;
        width: 100%;
        background: transparent !important;
        border: none !important;
    }
    .fc-event-attendance .att-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    
    .fc-event-notice {
        border-left: 3px solid #7c3aed !important;
    }
    .fc-event-event {
        border-left: 3px solid #2563eb !important;
    }
    
    /* Premium tweaks to Fullcalendar */
    .fc-theme-bootstrap a:not([href]) {
        color: inherit;
    }
    .fc-daygrid-day-number {
        font-weight: 600;
        color: #475569;
    }
    .fc .fc-toolbar-title {
        font-size: 1.25em;
        font-weight: 700;
        color: #1e293b;
    }
    .fc-day-today {
        background-color: #f1f5f9 !important;
    }
    
    /* MOBILE OPTIMIZATION */
    @media (max-width: 767px) {
        .fc .fc-toolbar {
            flex-direction: column;
            gap: 12px;
            align-items: center;
        }
        .fc .fc-toolbar-title {
            font-size: 1.15rem;
            text-align: center;
        }
        .fc-toolbar-chunk {
            display: flex;
            justify-content: center;
        }
        .fc-event-attendance .att-badge {
            padding: 2px 4px;
            font-size: 0.65rem;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block; /* Allows truncation to work */
            text-align: center;
        }
        .fc-event-attendance .att-badge i {
            display: none; /* Hide icons on mobile for space */
        }
        .fc-event-custom {
            font-size: 0.7rem;
            padding: 2px 4px;
        }
        .fc-event-custom i {
            display: none; /* Hide notice icons on small screens */
        }
    }

    /* --- MOBILE APP GRID MENU STYLES --- */
    .mobile-app-wrapper {
        background-color: #ffffff;
        border-radius: 20px 20px 0 0;
        padding: 20px 15px;
        margin-top: 10px;
        box-shadow: 0 -4px 15px rgba(0,0,0,0.05);
    }
    .mobile-section-title {
        font-size: 0.85rem;
        font-weight: 700;
        color: #1e3a8a;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 18px;
        margin-top: 30px;
    }
    .mobile-section-title:first-child {
        margin-top: 5px;
    }
    .mobile-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px 10px;
        text-align: center;
    }
    .mobile-grid-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none !important;
        color: #334155;
    }
    .mobile-grid-icon {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        background-color: #f8f9fa; /* standard bootstrap light background */
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
        position: relative;
    }
    .mobile-grid-item:hover .mobile-grid-icon,
    .mobile-grid-item:active .mobile-grid-icon {
        transform: scale(0.92) translateY(-2px);
        background-color: #e2e8f0;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        border-color: #cbd5e1;
    }
    .mobile-grid-label {
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.2;
        max-width: 100%;
        color: #475569;
    }
</style>
@stop

@section('content')
@if(!empty($noCurrentSession))
<div class="alert alert-warning alert-dismissible shadow-sm" style="border-left: 4px solid #f59e0b; border-radius: 8px;">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <h5 class="mb-1"><i class="icon fas fa-exclamation-triangle"></i> Not Enrolled in Current Session</h5>
    This student is not enrolled in the current academic session. Some features like timetable, exams, and notices may be unavailable. Please contact the school administration if this is unexpected.
</div>
@endif
<!-- MOBILE APP VIEW (Hidden on desktop) -->
<div class="d-block d-md-none mobile-app-wrapper">
    <!-- Selected Student Profile Mobile Header -->
    <div class="d-flex align-items-center mb-4 p-3 shadow-sm" style="background-color: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
        <img src="{{ $student->photo ? \App\Support\Media::url($student->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($student->first_name, 0, 1) }}" 
             alt="Student" class="rounded-circle shadow-sm mr-3" style="width: 55px; height: 55px; object-fit: cover; border: 2px solid #fff;">
        <div class="flex-grow-1">
            <h6 class="mb-1 font-weight-bold" style="color: #0f172a; font-size: 1.05rem;">{{ $student->full_name }}</h6>
            <div class="d-flex justify-content-between align-items-center w-100">
                <span class="badge badge-primary px-2" style="font-size: 0.7rem; font-weight: 500;">@term('class') {{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} ({{ $student->currentSession?->section?->name ?? 'N/A' }})</span>
                <span class="text-muted" style="font-size: 0.75rem;"><i class="fas fa-id-card opacity-50 mr-1"></i>{{ $student->admission_no }}</span>
            </div>
        </div>
    </div>

    <div class="mobile-section-title" style="margin-top: 10px;">QUICK ACTIONS</div>
    <div class="mobile-grid">
        <a href="{{ route('parent.communication.email') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-envelope text-danger"></i></div>
            <div class="mobile-grid-label">Email History</div>
        </a>
        <a href="{{ route('parent.fees.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-money-bill-wave text-success"></i></div>
            <div class="mobile-grid-label">Fee Payments</div>
        </a>
        <a href="{{ route('parent.fees.history') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-history text-secondary"></i></div>
            <div class="mobile-grid-label">Transaction History</div>
        </a>
        <a href="{{ route('parent.attendance.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-calendar-alt text-primary"></i></div>
            <div class="mobile-grid-label">Attendance</div>
        </a>
    </div>

    <div class="mobile-section-title">ACADEMICS</div>
    <div class="mobile-grid">
        <a href="{{ route('parent.timetable.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-table text-indigo"></i></div>
            <div class="mobile-grid-label">Timetable</div>
        </a>
        <a href="{{ route('parent.attendance.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-calendar-alt text-primary"></i></div>
            <div class="mobile-grid-label">Attendance</div>
        </a>
        <a href="{{ route('parent.exams.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-graduation-cap text-warning"></i></div>
            <div class="mobile-grid-label">Exams & Reports</div>
        </a>
        <a href="{{ route('parent.online-exam.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-laptop text-info"></i></div>
            <div class="mobile-grid-label">Online Exams</div>
        </a>
        <a href="{{ route('parent.homework.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-edit text-purple"></i></div>
            <div class="mobile-grid-label">Homework</div>
        </a>
        <a href="{{ route('parent.study-center.classwork') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-book-open text-primary"></i></div>
            <div class="mobile-grid-label">Classwork</div>
        </a>
        <a href="{{ route('parent.study-center.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-book-reader text-teal"></i></div>
            <div class="mobile-grid-label">Study Center</div>
        </a>
    </div>

    <div class="mobile-section-title">COMMUNICATIONS</div>
    <div class="mobile-grid">
        <a href="{{ route('parent.notices.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-bullhorn text-warning"></i></div>
            <div class="mobile-grid-label">Notice Board</div>
        </a>
        <a href="{{ route('parent.communication.sms') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon">
                <i class="fas fa-sms text-primary"></i>
            </div>
            <div class="mobile-grid-label">SMS History</div>
        </a>
        <a href="{{ route('parent.communication.whatsapp') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon">
                <i class="fab fa-whatsapp text-success"></i>
            </div>
            <div class="mobile-grid-label">WhatsApp History</div>
        </a>
        <a href="{{ route('parent.communication.email') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-envelope text-danger"></i></div>
            <div class="mobile-grid-label">Email History</div>
        </a>
    </div>
    
    <div class="mobile-section-title">SERVICES & RESOURCES</div>
    <div class="mobile-grid">
        <a href="{{ route('parent.transport.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-bus-alt text-info"></i></div>
            <div class="mobile-grid-label">Transport Tracking</div>
        </a>
        <a href="{{ route('parent.library.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-book-open text-primary"></i></div>
            <div class="mobile-grid-label">Library</div>
        </a>
        <a href="{{ route('parent.hostel.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-hotel text-maroon"></i></div>
            <div class="mobile-grid-label">Hostel</div>
        </a>
        <a href="{{ route('parent.documents.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-folder text-warning"></i></div>
            <div class="mobile-grid-label">Documents</div>
        </a>
    </div>

    <div class="mobile-section-title">HELP & SUPPORT</div>
    <div class="mobile-grid">
        <a href="{{ route('parent.knowledge-base.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-book text-orange"></i></div>
            <div class="mobile-grid-label">Knowledge Base</div>
        </a>
        <a href="{{ route('parent.chatbot.index') }}" class="mobile-grid-item">
            <div class="mobile-grid-icon"><i class="fas fa-robot text-purple"></i></div>
            <div class="mobile-grid-label">AI Assistant</div>
        </a>
    </div>
</div>

<!-- DESKTOP DASHBOARD (Hidden on mobile) -->
<div class="row d-none d-md-flex">
    {{-- Left Column: Student Profile --}}
    <div class="col-md-4">
        {{-- Student Profile Card --}}
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden; margin-bottom: 24px; background-color: #ffffff;">
            {{-- Top Gradient Ribbon --}}
            <div style="background: linear-gradient(135deg, var(--tpl-primary-soft) 0%, var(--tpl-primary-border) 100%); height: 85px; width: 100%;"></div>
            
            <div class="card-body box-profile px-4 pb-4" style="padding-top: 0; position: relative;">
                <div class="text-center mb-3" style="margin-top: -45px;">
                    <img class="profile-user-img img-fluid img-circle shadow-sm"
                         src="{{ $student->photo ? \App\Support\Media::url($student->photo) : 'https://placehold.co/128x128/EBF2FA/7F92B4?text=' . substr($student->first_name, 0, 1) }}"
                         alt="User profile picture" style="width:105px; height:105px; border: 4px solid #fff; background-color: #fff; object-fit: cover;">
                </div>
                <h3 class="profile-username text-center font-weight-bold" style="color: #1e293b; font-size: 1.35rem; margin-bottom: 2px;">{{ $student->full_name }}</h3>
                <p class="text-muted text-center mb-4" style="font-size: 0.95rem;">
                    @term('class'): <span class="badge badge-light border text-dark shadow-sm px-2 py-1 mx-1">{{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} ({{ $student->currentSession?->section?->name ?? 'N/A' }})</span>
                </p>
                <ul class="list-group list-group-unbordered mb-0">
                    <li class="list-group-item d-flex justify-content-between align-items-center" style="border-color: #f1f5f9; padding: 14px 4px;">
                        <span class="text-muted"><i class="fas fa-id-card mr-2 opacity-50"></i> Admission No.</span>
                        <span class="font-weight-bold text-dark">{{ $student->admission_no }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center" style="border-color: #f1f5f9; padding: 14px 4px;">
                        <span class="text-muted"><i class="fas fa-hashtag mr-2 opacity-50"></i> Roll Number</span>
                        <span class="font-weight-bold text-dark">{{ $student->roll_no }}</span>
                    </li>
                     <li class="list-group-item d-flex justify-content-between align-items-center pb-0" style="border-color: transparent !important; padding: 14px 4px;">
                        <span class="text-muted"><i class="fas fa-birthday-cake mr-2 opacity-50"></i> Date of Birth</span>
                        <span class="font-weight-bold text-dark">{{ \Carbon\Carbon::parse($student->date_of_birth)->format('d M, Y') }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Notice Board Card (Moved to left column for better fit) --}}
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-2">
                <h3 class="card-title font-weight-bold w-100" style="color: #1e293b; font-size: 1.15rem;">
                    <i class="fas fa-bullhorn text-warning mr-2"></i> Notice Board
                </h3>
            </div>
            <div class="card-body px-4 pb-4 pt-2">
                @if($notices->count() > 0)
                    <marquee direction="up" scrollamount="2" scrolldelay="20" height="320" behavior="scroll" onmouseover="this.stop();" onmouseout="this.start();" style="padding-right: 5px;">
                        @foreach($notices as $notice)
                            <div class="post mb-4 pb-3" style="border-bottom: 1px solid #f1f5f9; @if($loop->last) border-bottom: none; margin-bottom: 0 !important; padding-bottom: 0 !important; @endif">
                                <div class="user-block mb-2">
                                    <span class="username ml-0 mb-1 d-block text-truncate">
                                        <a href="#" class="font-weight-bold" style="color: #e65100; font-size: 1.05rem;" title="{{ $notice->title }}">{{ $notice->title }}</a>
                                    </span>
                                    <span class="description ml-0 text-muted" style="font-size: 0.82rem;">
                                        <i class="far fa-clock mr-1"></i> Published on {{ \Carbon\Carbon::parse($notice->published_at)->format('d M, Y') }}
                                    </span>
                                </div>
                                <div class="p-0 text-muted" style="font-size: 0.95rem; line-height: 1.5;">{!! strip_tags($notice->content) !!}</div>
                            </div>
                        @endforeach
                    </marquee>
                @else
                    <div class="text-center py-4">
                        <i class="fas fa-info-circle text-muted mb-2" style="font-size: 2rem; opacity: 0.4;"></i>
                        <p class="text-muted mb-0">No recent notices from the school.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right Column: Widgets and NEW Calendar --}}
    <div class="col-md-8">
        {{-- Top Row Widgets --}}
        <div class="row">
            <div class="col-md-6">
                 <div class="info-box bg-danger">
                    <span class="info-box-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Due Fees</span>
                        <span class="info-box-number">
                            {{ $student->school->currency_symbol }} {{ number_format($student->total_due ?? 0, 2) }}
                        </span>
                    </div>
                </div>
            </div>
             <div class="col-md-6">
                 <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-calendar-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Today's Attendance</span>
                        <span class="info-box-number">
                           @if($attendance)
                                <span class="badge badge-light">{{ $attendance->status }}</span>
                           @else
                                <span class="badge badge-secondary">Not Marked Yet</span>
                           @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-4 px-4 pb-2">
                <h3 class="card-title font-weight-bold w-100" style="color: #1e293b; font-size: 1.15rem;">
                    <i class="fas fa-bolt text-warning mr-2"></i> Quick Actions
                </h3>
            </div>
            <div class="card-body text-center pt-2 pb-4">
                <a href="{{ route('parent.fees.index') }}" class="btn btn-app bg-success shadow-sm mb-2"><i class="fas fa-money-bill-wave"></i> Pay Fees</a>
                <a href="{{ route('parent.attendance.index') }}" class="btn btn-app bg-primary shadow-sm mb-2"><i class="fas fa-calendar-alt"></i> Attendance</a>
                <a href="{{ route('parent.exams.index') }}" class="btn btn-app bg-warning shadow-sm mb-2"><i class="fas fa-graduation-cap"></i> Exam Report</a>
                <a href="{{ route('parent.documents.index') }}" class="btn btn-app bg-info shadow-sm mb-2"><i class="fas fa-folder"></i> Documents</a>
                
                <a href="{{ route('parent.communication.whatsapp') }}" class="btn btn-app bg-teal shadow-sm mb-2" style="background-color: #25D366 !important; color: white;"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                <a href="{{ route('parent.communication.sms') }}" class="btn btn-app bg-purple shadow-sm mb-2"><i class="fas fa-sms"></i> SMS</a>
                <a href="{{ route('parent.communication.email') }}" class="btn btn-app bg-danger shadow-sm mb-2"><i class="fas fa-envelope"></i> Mail</a>
            </div>
        </div>
        
        {{-- 2. ADD THE CALENDAR CARD --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold" style="color: #1e293b;">
                    <i class="fas fa-calendar-alt text-primary mr-2"></i> Student Activity Calendar
                </h3>
            </div>
            <div class="card-body">
                <!-- Legend -->
                <div class="d-flex justify-content-center flex-wrap gap-3 mb-4 pb-3 border-bottom text-sm">
                    <span class="mr-3"><i class="fas fa-circle text-success" style="font-size: 10px;"></i> Present</span>
                    <span class="mr-3"><i class="fas fa-circle text-danger" style="font-size: 10px;"></i> Absent</span>
                    <span class="mr-3"><i class="fas fa-circle text-warning" style="font-size: 10px;"></i> Late</span>
                    <span class="mr-3"><i class="fas fa-circle text-indigo" style="color: #a855f7 !important; font-size: 10px;"></i> Notice</span>
                    <span class="mr-3"><i class="fas fa-circle text-primary" style="font-size: 10px;"></i> Event/Holiday</span>
                </div>
                
                <!-- THE CALENDAR -->
                <div id="calendar"></div>
            </div>
        </div>
    </div>
</div>

{{-- Event Details Modal --}}
<div class="modal fade" id="eventModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
      <div class="modal-header" id="modalHeader">
        <h5 class="modal-title font-weight-bold" id="modalTitle">Event Details</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
        <div class="d-flex align-items-center mb-3">
            <div id="modalIconContainer" class="mr-3 h3 mb-0"></div>
            <div>
                <h6 class="mb-0 text-muted" id="modalDate">Date</h6>
                <span id="modalBadge" class="badge">Type</span>
            </div>
        </div>
        <hr>
        <div id="modalDescription" class="text-body" style="font-size: 0.95rem; line-height: 1.6;">
            <!-- Description goes here -->
        </div>
      </div>
      <div class="modal-footer bg-light border-top-0">
        <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@stop



{{-- 3. ADD THE JAVASCRIPT FOR THE CALENDAR --}}
@section('js')
<script>
$(function () {
    // Initialize the calendar
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
      headerToolbar: {
        left  : 'prev,next today',
        center: 'title',
        right : 'dayGridMonth,listWeek'
      },
      themeSystem: 'bootstrap',
      events: {!! $calendarEventsJson !!},
      
      // CUSTOM RENDERING: Render attendance as subtle pills, notices/events as bars
      eventContent: function(arg) {
        var eventType = arg.event.extendedProps.type;
        var icon = arg.event.extendedProps.icon || 'fas fa-info-circle';
        
        let customHtml = '';
        
        if (eventType === 'attendance') {
            // Attendance gets a small centered pill
            customHtml = `
                <div class="fc-event-attendance" title="${arg.event.title}">
                    <span class="att-badge" style="background-color: ${arg.event.backgroundColor}; color: ${arg.event.textColor}; border: 1px solid ${arg.event.borderColor};">
                        <i class="${icon}"></i> ${arg.event.title}
                    </span>
                </div>
            `;
        } else {
            // Notices and Events get standard colored bars
            customHtml = `
                <div class="fc-event-custom fc-event-${eventType}" style="background-color: ${arg.event.backgroundColor}; color: ${arg.event.textColor};" title="${arg.event.title}">
                    <i class="${icon}"></i> <span>${arg.event.title}</span>
                </div>
            `;
        }
        
        return { html: customHtml };
      },

      // INTERACTIVITY: Show modal on click
      eventClick: function(info) {
        info.jsEvent.preventDefault(); // Prevent browser navigation
        
        const props = info.event.extendedProps;
        const eColor = info.event.backgroundColor;
        const eBorder = info.event.borderColor;
        const eText = info.event.textColor;
        
        // Setup Modal UI based on Event Color
        $('#modalHeader').css({
            'background-color': eColor,
            'border-bottom': '2px solid ' + eBorder,
            'color': eText
        });
        $('.close.text-white').css('color', eText + ' !important'); // Fix close button color
        
        $('#modalTitle').text(info.event.title);
        
        // Format date beautifully
        const d = info.event.start;
        const dateStr = d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        $('#modalDate').text(dateStr);
        
        $('#modalIconContainer').html(`<i class="${props.icon}" style="color: ${eText};"></i>`);
        
        $('#modalBadge').attr('class', props.badgeClass || 'badge badge-secondary');
        $('#modalBadge').text((props.type || 'Event').toUpperCase());
        
        $('#modalDescription').html(props.description || 'No additional details available.');
        
        // Show Modal
        $('#eventModal').modal('show');
      }
    });

    calendar.render();
});
</script>
@stop

@section('footer')
    @include('partials.footer')
@stop