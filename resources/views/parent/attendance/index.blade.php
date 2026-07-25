@extends('adminlte::page')

@section('title', 'Attendance History')

@section('content_header')
<div class="d-flex align-items-center tpl-page-head">
    <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
        <i class="fas fa-chevron-left fa-lg"></i>
    </a>
    <h1 class="m-0">Attendance History for {{ $student->full_name }}</h1>
</div>
@stop

@section('css')
<style>
    /* ── Attendance calendar (at-*) — built on the tpl design language ── */

    /* Month navigation */
    .at-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--tpl-line);
    }
    .at-month { font-size: 15px; font-weight: 700; color: var(--tpl-text); margin: 0; }

    /* Summary tiles — colour carries the meaning here, so these stay vivid.
       Each gradient derives from a semantic token (solid fallback first). */
    .at-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 168px), 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }
    .at-stat {
        display: flex;
        align-items: center;
        gap: 12px;
        border-radius: var(--tpl-radius);
        padding: 12px 14px;
        color: #fff;
        box-shadow: 0 4px 14px rgba(17, 24, 39, .12);
    }
    .at-stat.is-present { background: var(--tpl-green); background: linear-gradient(135deg, var(--tpl-green-2), var(--tpl-green)); }
    .at-stat.is-absent  { background: var(--tpl-red); background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-red) 82%, #ffffff), var(--tpl-red)); }
    .at-stat.is-late    { background: var(--tpl-amber); background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-amber) 72%, #ffffff), var(--tpl-amber)); }
    .at-stat.is-half    { background: var(--tpl-blue); background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-blue) 68%, #ffffff), var(--tpl-blue)); }
    .at-stat.is-holiday { background: var(--tpl-violet); background: linear-gradient(135deg, color-mix(in srgb, var(--tpl-violet) 72%, #ffffff), var(--tpl-violet)); }

    .at-stat-ico {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: var(--tpl-radius-sm);
        background: rgba(255, 255, 255, .22);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .at-stat-k { display: block; font-size: 10.5px; font-weight: 600; letter-spacing: .5px; text-transform: uppercase; opacity: .85; }
    .at-stat-v { font-size: 1.35rem; font-weight: 700; line-height: 1.2; }

    /* Calendar grid */
    .at-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 6px; }
    .at-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; min-width: 800px; }
    .at-head {
        text-align: center;
        padding: 9px;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--tpl-text-2);
        background: var(--tpl-bg-soft);
        border-radius: var(--tpl-radius-sm);
    }

    .at-day {
        display: flex;
        flex-direction: column;
        min-height: 108px;
        padding: 8px;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
    }
    .at-day-empty { background: var(--tpl-bg-soft); border-style: dashed; border-color: var(--tpl-border-strong); }
    .at-day-num {
        font-size: 13.5px;
        font-weight: 700;
        color: var(--tpl-text);
        border-bottom: 1px solid var(--tpl-divider);
        padding-bottom: 4px;
        margin-bottom: 6px;
    }
    .at-today { box-shadow: 0 0 0 2px var(--tpl-primary); }
    .at-today .at-day-num { color: var(--tpl-primary); }

    .at-status {
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
        padding: 4px 2px;
        border-radius: 4px;
        margin: 2px 0;
    }
    .at-meta { font-size: 11px; color: var(--tpl-text-3); margin-top: auto; }
    .at-punch { display: block; white-space: nowrap; font-weight: 600; margin-top: 2px; }
    .at-method { display: inline-block; margin-top: 4px; opacity: .9; }

    /* Status tints */
    .at-present  { background: var(--tpl-green-soft); border-left: 4px solid var(--tpl-green-2); }
    .at-present .at-status { background: color-mix(in srgb, var(--tpl-green) 16%, #ffffff); color: var(--tpl-green); }
    .at-absent   { background: var(--tpl-red-soft); border-left: 4px solid var(--tpl-red); }
    .at-absent .at-status { background: color-mix(in srgb, var(--tpl-red) 14%, #ffffff); color: var(--tpl-red); }
    .at-late     { background: var(--tpl-amber-soft); border-left: 4px solid var(--tpl-amber); }
    .at-late .at-status { background: color-mix(in srgb, var(--tpl-amber) 16%, #ffffff); color: var(--tpl-amber); }
    .at-half-day { background: var(--tpl-blue-soft); border-left: 4px solid var(--tpl-blue); }
    .at-half-day .at-status { background: color-mix(in srgb, var(--tpl-blue) 14%, #ffffff); color: var(--tpl-blue); }
    .at-holiday  { background: var(--tpl-violet-soft); border-left: 4px solid var(--tpl-violet); }
    .at-holiday .at-status { background: color-mix(in srgb, var(--tpl-violet) 14%, #ffffff); color: var(--tpl-violet); }
    .at-weekend  { background: var(--tpl-bg-soft); }
    .at-weekend .at-day-num { color: var(--tpl-text-muted); }
</style>
@stop

@section('content')
<div class="tpl-card no-hover">
    {{-- Month navigation --}}
    <div class="at-nav">
        <a href="{{ route('parent.attendance.index', ['month' => $prevMonth->month, 'year' => $prevMonth->year]) }}" class="btn tpl-btn-ghost">
            <i class="fas fa-chevron-left mr-1"></i> Prev
        </a>
        <h3 class="at-month">{{ $date->format('F Y') }}</h3>
        <a href="{{ route('parent.attendance.index', ['month' => $nextMonth->month, 'year' => $nextMonth->year]) }}" class="btn tpl-btn-ghost">
            Next <i class="fas fa-chevron-right ml-1"></i>
        </a>
    </div>

    <div class="tpl-card-body">
        {{-- Summary --}}
        <div class="at-stats">
            @foreach([
                ['Present', $summary['present'], 'is-present', 'fa-check'],
                ['Absent', $summary['absent'], 'is-absent', 'fa-times'],
                ['Late', $summary['late'], 'is-late', 'fa-clock'],
                ['Half Day', $summary['half_day'], 'is-half', 'fa-star-half-alt'],
                ['Holidays', $summary['holidays'], 'is-holiday', 'fa-calendar-check'],
            ] as [$label, $value, $tone, $icon])
                <div class="at-stat {{ $tone }}">
                    <span class="at-stat-ico"><i class="fas {{ $icon }}"></i></span>
                    <div style="min-width:0">
                        <span class="at-stat-k">{{ $label }}</span>
                        <div class="at-stat-v">{{ $value }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Calendar --}}
        <div class="at-wrap">
            <div class="at-grid">
                @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                    <div class="at-head">{{ $dayName }}</div>
                @endforeach

                {{-- Leading blanks --}}
                @for($i = 0; $i < $startOfMonthDayOfWeek; $i++)
                    <div class="at-day at-day-empty"></div>
                @endfor

                @for($day = 1; $day <= $daysInMonth; $day++)
                    @php
                        $currentDate = \Carbon\Carbon::create($date->year, $date->month, $day);
                        $attendanceRecord = $attendancesByKey->get($day);
                        $isHoliday = in_array($currentDate->format('Y-m-d'), $holidayDates);

                        $statusClass = match (true) {
                            (bool) $attendanceRecord => 'at-' . strtolower(str_replace(' ', '-', $attendanceRecord->status)),
                            $isHoliday => 'at-holiday',
                            $currentDate->isSunday() => 'at-weekend',
                            default => '',
                        };
                    @endphp
                    <div class="at-day {{ $statusClass }} {{ $currentDate->isToday() ? 'at-today' : '' }}">
                        <div class="at-day-num">{{ $day }}</div>

                        @if($attendanceRecord)
                            <div class="at-status">{{ $attendanceRecord->status }}</div>
                            <div class="at-meta">
                                @if($attendanceRecord->punch_in_time)
                                    <span class="at-punch" title="Punch in">
                                        <i class="fas fa-sign-in-alt mr-1" style="color: var(--tpl-green);"></i>{{ $attendanceRecord->punch_in_time->format('h:i A') }}
                                    </span>
                                @endif
                                @if($attendanceRecord->punch_out_time)
                                    <span class="at-punch" title="Punch out">
                                        <i class="fas fa-sign-out-alt mr-1" style="color: var(--tpl-red);"></i>{{ $attendanceRecord->punch_out_time->format('h:i A') }}
                                    </span>
                                @endif
                                @if($attendanceRecord->method === 'biometric')
                                    <span class="at-method" title="Biometric entry"><i class="fas fa-fingerprint mr-1"></i>Biometric</span>
                                @else
                                    <span class="at-method" title="Manual entry"><i class="fas fa-edit mr-1"></i>Manual</span>
                                @endif
                            </div>
                        @elseif($isHoliday)
                            <div class="at-status">Holiday</div>
                        @endif
                    </div>
                @endfor
            </div>
        </div>
    </div>
</div>
@stop
