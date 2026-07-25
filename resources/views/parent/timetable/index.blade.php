@extends('adminlte::page')

@section('title', term('class') . ' Timetable')

@section('content_header')
<div class="d-flex align-items-center tpl-page-head">
    <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
        <i class="fas fa-chevron-left fa-lg"></i>
    </a>
    <h1 class="m-0">@term('class') Timetable for {{ $student->full_name }}</h1>
</div>
@stop

@section('css')
<style>
    /* ── Timetable (tt-*) — built on the tpl design language ── */

    /* Dense matrix: stays a scrollable grid on every width (never stacked). */
    .tt-wrap { overflow-x: auto; }
    .tt-table { margin: 0; }
    .tt-table th,
    .tt-table td { text-align: center; vertical-align: middle !important; }
    .tt-table thead th { text-align: center; }

    .tt-slot { background: var(--tpl-bg-soft); min-width: 130px; }
    .tt-slot strong { display: block; color: var(--tpl-text); font-size: 13.5px; }
    .tt-slot-time { font-size: 11.5px; color: var(--tpl-text-3); margin-top: 3px; line-height: 1.5; }

    .tt-period {
        background: var(--tpl-primary-soft);
        border-left: 3px solid var(--tpl-primary);
        border-radius: var(--tpl-radius-sm);
        padding: 8px 10px;
        min-width: 130px;
    }
    .tt-period strong { display: block; font-size: 13.5px; color: var(--tpl-text); }
    .tt-period span { font-size: 12px; color: var(--tpl-text-3); }
    .tt-free { color: var(--tpl-text-muted); }

    /* Today's column */
    .tt-table thead th.tt-today { background: var(--tpl-primary); color: #fff; }
    .tt-table tbody td.tt-today { background: color-mix(in srgb, var(--tpl-primary) 4%, #ffffff); }

    /* Mobile day tabs */
    .tt-tabs .nav { flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; gap: 8px; }
    .tt-tabs .nav::-webkit-scrollbar { display: none; }
    .tt-tabs .nav-link {
        border-radius: 999px;
        padding: 6px 15px;
        font-size: 13px;
        font-weight: 600;
        color: var(--tpl-text-2);
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        white-space: nowrap;
    }
    .tt-tabs .nav-link.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }

    .tt-day-title { font-size: 14px; font-weight: 700; color: var(--tpl-text); margin: 14px 0 10px; }

    .tt-row {
        display: flex;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        overflow: hidden;
        margin-bottom: 8px;
    }
    .tt-row-slot {
        width: 104px;
        flex-shrink: 0;
        padding: 12px 8px;
        text-align: center;
        background: var(--tpl-bg-soft);
        border-right: 1px solid var(--tpl-border);
    }
    .tt-row-slot strong { display: block; font-size: 13px; color: var(--tpl-text); margin-bottom: 2px; }
    .tt-row-slot span { display: block; font-size: 11px; color: var(--tpl-text-3); }
    .tt-row-body { flex: 1 1 auto; padding: 12px 14px; display: flex; flex-direction: column; justify-content: center; }
    .tt-row-subject { font-size: 14px; font-weight: 700; color: var(--tpl-text); margin: 0; }
    .tt-row-teacher { font-size: 12.5px; color: var(--tpl-text-3); margin-top: 2px; }
    .tt-row-teacher i { color: var(--tpl-primary); margin-right: 4px; }
</style>
@stop

@section('content')
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="far fa-calendar-alt"></i> Weekly Schedule</h5>
    </div>

    @if(count($timetable) > 0)
        @php $today = \Carbon\Carbon::now()->format('l'); @endphp

        {{-- Desktop --}}
        <div class="tt-wrap d-none d-md-block">
            <table class="table tpl-table tt-table">
                <thead>
                    <tr>
                        <th style="width:150px;">Time</th>
                        @foreach($days as $day)
                            <th class="{{ $day === $today ? 'tt-today' : '' }}">{{ $day }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeSlots as $slot)
                        <tr>
                            <td class="tt-slot">
                                <strong>{{ $slot->name }}</strong>
                                <div class="tt-slot-time">
                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}<br>
                                    {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                                </div>
                            </td>
                            @foreach($days as $day)
                                <td class="{{ $day === $today ? 'tt-today' : '' }}">
                                    @if(isset($timetable[$day][$slot->id]))
                                        <div class="tt-period mx-auto">
                                            <strong>{{ $timetable[$day][$slot->id]['subject'] }}</strong>
                                            <span>{{ $timetable[$day][$slot->id]['teacher'] }}</span>
                                        </div>
                                    @else
                                        <span class="tt-free">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <div class="tt-tabs d-block d-md-none tpl-card-body">
            @php
                // Open on today when it is a working day, else the first day.
                $activeDay = \App\Support\Timetable\Days::isValid($today) ? $today : ($days[0] ?? null);
            @endphp

            <ul class="nav" id="timetable-tabs" role="tablist">
                @foreach($days as $day)
                    <li class="nav-item" role="presentation">
                        <a class="nav-link {{ $day === $activeDay ? 'active' : '' }}"
                           id="tab-{{ $day }}" data-toggle="pill" href="#pane-{{ $day }}"
                           role="tab" aria-selected="{{ $day === $activeDay ? 'true' : 'false' }}">
                            {{ substr($day, 0, 3) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="tab-content">
                @foreach($days as $day)
                    <div class="tab-pane fade {{ $day === $activeDay ? 'show active' : '' }}" id="pane-{{ $day }}" role="tabpanel">
                        <div class="tt-day-title">{{ $day }}{{ $day === $today ? ' · Today' : '' }}</div>

                        @foreach($timeSlots as $slot)
                            <div class="tt-row">
                                <div class="tt-row-slot">
                                    <strong>{{ $slot->name }}</strong>
                                    <span>{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}</span>
                                    <span>{{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</span>
                                </div>
                                <div class="tt-row-body">
                                    @if(isset($timetable[$day][$slot->id]))
                                        <p class="tt-row-subject">{{ $timetable[$day][$slot->id]['subject'] }}</p>
                                        <span class="tt-row-teacher"><i class="fas fa-user-circle"></i>{{ $timetable[$day][$slot->id]['teacher'] }}</span>
                                    @else
                                        <span class="tt-free font-italic">Free period</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="far fa-calendar-times"></i></div>
            <div class="tpl-empty-title">Timetable not available</div>
            <div class="tpl-empty-sub">The class timetable has not been set up by the school for {{ $student->first_name }}'s section yet.</div>
        </div>
    @endif
</div>
@stop
