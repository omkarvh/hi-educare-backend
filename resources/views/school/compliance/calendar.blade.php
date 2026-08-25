@extends('adminlte::page')

@section('title', 'Compliance Calendar')

@php
    $typeChip = ['Document' => 'is-indigo', 'Affiliation' => 'is-blue', 'Statutory' => 'is-muted'];
@endphp

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="tpl-page-head">
        <h3 class="mb-0"><i class="fas fa-calendar-alt mr-2"></i>Compliance Calendar</h3>
        <small class="text-muted">Upcoming statutory dates — document expiries, affiliation validity and reporting windows.</small>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-calendar-day"></i> Upcoming Dates</h5>
            <span class="text-muted" style="font-size:12px;">{{ count($events) }} event(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead><tr><th>Date</th><th>In</th><th>Type</th><th>Event</th></tr></thead>
                <tbody>
                    @forelse($events as $ev)
                        @php($date = \Carbon\Carbon::parse($ev['date']))
                        @php($days = (int) $today->diffInDays($date, false))
                        <tr>
                            <td>{{ $date->format('d M Y') }}</td>
                            <td>
                                @if($days < 0)<span class="tpl-chip is-red">{{ abs($days) }}d ago</span>
                                @elseif($days === 0)<span class="tpl-chip is-red">Today</span>
                                @elseif($days <= 30)<span class="tpl-chip is-amber">{{ $days }}d</span>
                                @else<span class="text-muted">{{ $days }}d</span>@endif
                            </td>
                            <td><span class="tpl-chip {{ $typeChip[$ev['type']] ?? 'is-muted' }}">{{ $ev['type'] }}</span></td>
                            <td>{{ $ev['label'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-calendar-alt"></i></div>
                                <div class="tpl-empty-title">No upcoming compliance dates</div>
                                <div class="tpl-empty-sub">Add documents with expiry dates to populate this calendar.</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
