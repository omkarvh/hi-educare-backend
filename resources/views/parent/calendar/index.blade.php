@extends('adminlte::page')

@section('title', 'Academic Calendar')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
            <i class="fas fa-chevron-left fa-lg"></i>
        </a>
        <h1 class="m-0 font-weight-bold">Calendar</h1>
    </div>
@stop

@section('css')
<style>
    body { background-color: #f8fafc; }
    .nav-tabs-custom {
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        margin-bottom: 20px;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        background: transparent;
        color: #64748b;
        font-weight: 600;
        padding: 12px 20px;
        flex: 1;
        text-align: center;
        border-bottom: 3px solid transparent;
        transition: all 0.3s ease;
    }
    .nav-tabs-custom .nav-link.active {
        color: #1e3a8a;
        border-bottom: 3px solid #1e3a8a;
    }

    /* Monthly View Calendar */
    .mini-calendar {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }
    .calendar-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
    .calendar-header h5 {
        margin: 0;
        color: #1e293b;
        font-weight: 600;
    }
    .calendar-header button {
        background: none;
        border: none;
        color: #3b82f6;
        cursor: pointer;
        padding: 5px;
    }
    .calendar-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        text-align: center;
        margin-bottom: 10px;
    }
    .calendar-days span {
        color: #94a3b8;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    .calendar-dates {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 5px;
        text-align: center;
    }
    .calendar-date {
        padding: 10px 0;
        cursor: pointer;
        border-radius: 50%;
        color: #334155;
        font-weight: 500;
        transition: all 0.2s;
        display: flex;
        justify-content: center;
        align-items: center;
        width: 40px;
        height: 40px;
        margin: 0 auto;
    }
    .calendar-date:hover {
        background-color: #f1f5f9;
    }
    .calendar-date.active {
        background-color: #0ea5e9;
        color: white;
        box-shadow: 0 4px 10px rgba(14, 165, 233, 0.4);
    }
    .calendar-date.has-event {
        position: relative;
    }
    .calendar-date.has-event::after {
        content: '';
        position: absolute;
        bottom: 4px;
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background-color: #f43f5e;
    }
    .calendar-date.active.has-event::after {
        background-color: white;
    }
    .calendar-date.empty {
        cursor: default;
    }
    .calendar-date.empty:hover {
        background-color: transparent;
    }

    /* Events List */
    .events-header {
        color: #1e3a8a;
        font-weight: 600;
        margin-bottom: 15px;
        font-size: 1.1rem;
    }
    .event-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 15px;
    }
    .event-card-header {
        background-color: #0ea5e9;
        color: white;
        padding: 10px 15px;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
    }
    .event-card-body {
        padding: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .event-card-body h6 {
        margin: 0;
        font-weight: 600;
        color: #1e293b;
        font-size: 1.1rem;
    }
    .event-badge {
        border: 1px solid #0ea5e9;
        color: #0ea5e9;
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        background: transparent;
    }

    /* Yearly View */
    .yearly-month {
        margin-bottom: 30px;
    }
    .month-badge {
        background: white;
        display: inline-block;
        padding: 5px 15px;
        border-radius: 8px 8px 0 0;
        font-weight: 600;
        color: #475569;
        font-size: 0.85rem;
        text-transform: uppercase;
        box-shadow: 0 -2px 5px rgba(0,0,0,0.02);
    }
    .month-banner {
        height: 120px;
        background-size: cover;
        background-position: center;
        border-radius: 0 12px 12px 12px;
        margin-bottom: 15px;
        background-color: #e2e8f0; /* fallback */
    }
    /* Simple gradients instead of images for banners to keep it self-contained */
    .banner-1 { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }
    .banner-2 { background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%); }
    .banner-3 { background: linear-gradient(135deg, #fdfbfb 0%, #ebedee 100%); }
    .banner-4 { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }

    .yearly-event-row {
        display: flex;
        margin-bottom: 15px;
    }
    .yearly-event-date {
        width: 70px;
        flex-shrink: 0;
        color: #1e3a8a;
        font-weight: 600;
        padding-top: 10px;
        text-align: right;
        padding-right: 15px;
    }
    .yearly-event-card {
        flex-grow: 1;
        background: #0ea5e9;
        border-radius: 8px;
        padding: 12px 15px;
        color: white;
        box-shadow: 0 4px 6px rgba(14, 165, 233, 0.2);
    }
    .yearly-event-type {
        font-size: 0.75rem;
        text-transform: uppercase;
        opacity: 0.9;
        margin-bottom: 4px;
        letter-spacing: 0.05em;
    }
    .yearly-event-title {
        font-size: 1.1rem;
        font-weight: 600;
        margin: 0;
    }
</style>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <!-- Custom Tabs -->
        <div class="nav nav-tabs-custom" role="tablist">
            <a class="nav-item nav-link active" id="monthly-tab" data-toggle="tab" href="#monthly" role="tab" aria-controls="monthly" aria-selected="true">Monthly</a>
            <a class="nav-item nav-link" id="yearly-tab" data-toggle="tab" href="#yearly" role="tab" aria-controls="yearly" aria-selected="false">Yearly</a>
        </div>

        <div class="tab-content">
            <!-- MONTHLY TAB -->
            <div class="tab-pane fade show active" id="monthly" role="tabpanel">
                <div class="mini-calendar" id="calendarApp">
                    <div class="calendar-header">
                        <button onclick="changeMonth(-1)"><i class="fas fa-chevron-left"></i></button>
                        <h5 id="currentMonthYear">May 2026</h5>
                        <button onclick="changeMonth(1)"><i class="fas fa-chevron-right"></i></button>
                    </div>
                    <div class="calendar-days">
                        <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                    </div>
                    <div class="calendar-dates" id="calendarDates">
                        <!-- JS injects dates here -->
                    </div>
                </div>

                <div class="events-list">
                    <h5 class="events-header">Events</h5>
                    <div id="selectedEventsContainer">
                        <!-- JS injects events here -->
                        <div class="text-center py-4 text-muted" id="noEventsMsg">
                            No events for selected date.
                        </div>
                    </div>
                </div>
            </div>

            <!-- YEARLY TAB -->
            <div class="tab-pane fade" id="yearly" role="tabpanel">
                @php $bannerIndex = 1; @endphp
                @foreach($eventsByMonth as $month => $monthEvents)
                    <div class="yearly-month">
                        <div class="month-badge">{{ $month }}</div>
                        <div class="month-banner banner-{{ $bannerIndex }}"></div>
                        
                        @foreach($monthEvents as $event)
                            <div class="yearly-event-row">
                                <div class="yearly-event-date">
                                    {{ $event->start_date->format('d, M') }}
                                </div>
                                <div class="yearly-event-card">
                                    <div class="yearly-event-type">{{ $event->type ?? 'Event' }}</div>
                                    <h4 class="yearly-event-title">{{ $event->title }}</h4>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @php 
                        $bannerIndex++;
                        if($bannerIndex > 4) $bannerIndex = 1;
                    @endphp
                @endforeach
                
                @if($eventsByMonth->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="far fa-calendar-times fa-3x mb-3 opacity-50"></i>
                        <h5>No Events Found</h5>
                        <p>There are no academic events scheduled for this year.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
@php
    $mappedEvents = $events->map(function($e) {
        return [
            'id' => $e->id,
            'title' => $e->title,
            'date' => $e->start_date->format('Y-m-d'),
            'type' => $e->type ?? 'event',
            'display_date' => $e->start_date->format('l, d M')
        ];
    })->values();
@endphp
<script>
    // Prepare events data from PHP
    const allEvents = @json($mappedEvents);

    let currentDate = new Date();
    let selectedDate = new Date();

    function renderCalendar() {
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();
        
        document.getElementById('currentMonthYear').textContent = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(currentDate);

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        
        const datesContainer = document.getElementById('calendarDates');
        datesContainer.innerHTML = '';

        // Empty slots
        for (let i = 0; i < firstDay; i++) {
            const div = document.createElement('div');
            div.className = 'calendar-date empty';
            datesContainer.appendChild(div);
        }

        // Days
        for (let i = 1; i <= daysInMonth; i++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
            const isToday = new Date().toDateString() === new Date(year, month, i).toDateString();
            const isSelected = selectedDate.toDateString() === new Date(year, month, i).toDateString();
            const hasEvent = allEvents.some(e => e.date === dateStr);

            const div = document.createElement('div');
            div.className = `calendar-date ${isSelected ? 'active' : ''} ${hasEvent ? 'has-event' : ''}`;
            div.textContent = i;
            div.onclick = () => selectDate(year, month, i);
            datesContainer.appendChild(div);
        }

        renderEvents();
    }

    function changeMonth(delta) {
        currentDate.setMonth(currentDate.getMonth() + delta);
        renderCalendar();
    }

    function selectDate(year, month, day) {
        selectedDate = new Date(year, month, day);
        renderCalendar(); // Re-render to update active class
    }

    function renderEvents() {
        const dateStr = `${selectedDate.getFullYear()}-${String(selectedDate.getMonth() + 1).padStart(2, '0')}-${String(selectedDate.getDate()).padStart(2, '0')}`;
        const dayEvents = allEvents.filter(e => e.date === dateStr);
        
        const container = document.getElementById('selectedEventsContainer');
        const noMsg = document.getElementById('noEventsMsg');

        // Remove all current event cards
        container.querySelectorAll('.event-card').forEach(el => el.remove());

        if (dayEvents.length === 0) {
            noMsg.style.display = 'block';
        } else {
            noMsg.style.display = 'none';
            dayEvents.forEach(event => {
                const card = document.createElement('div');
                card.className = 'event-card';
                card.innerHTML = `
                    <div class="event-card-header">
                        <i class="far fa-calendar-alt mr-2"></i> ${event.display_date}
                    </div>
                    <div class="event-card-body">
                        <h6>${event.title}</h6>
                        <span class="event-badge">${event.type.toUpperCase()}</span>
                    </div>
                `;
                container.appendChild(card);
            });
        }
    }

    // Initialize
    renderCalendar();
</script>
@stop
