@extends('adminlte::page')

@section('title', 'Birthday Manager')

@php
    $windows = ['today' => 'Today', 'week' => 'Next 7 days', 'month' => 'This month'];
@endphp

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Birthday Manager</h3>
        <small class="text-muted">Upcoming student &amp; staff birthdays and auto-send status</small>
    </div>
    <a href="{{ route('school.engagement.settings.edit') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-sliders-h mr-1"></i> Auto-send Settings
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="mb-3 d-flex flex-wrap" style="gap:6px;">
    @foreach($windows as $key => $lbl)
        <a href="{{ route('school.engagement.birthdays.index', ['window' => $key]) }}"
           class="tpl-pill {{ $window === $key ? 'active' : '' }}">
            {{ $lbl }} <span class="tpl-pill-count">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<div class="tpl-card mb-4">
    <div class="tpl-card-body p-0">
        <table class="table tpl-table tpl-table-stack mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Who</th>
                    <th>Birthday</th>
                    <th>Turning</th>
                    <th>When</th>
                    <th>Status</th>
                    <th class="text-right">Card</th>
                </tr>
            </thead>
            <tbody>
                @forelse($filtered as $p)
                    <tr>
                        <td class="tpl-cell-primary">{{ $p['name'] }}</td>
                        <td data-th="Who">
                            <span class="tpl-chip {{ $p['type'] === 'student' ? 'is-green' : 'is-blue' }}">
                                {{ ucfirst($p['type']) }}
                            </span>
                            <span class="text-muted ml-1">{{ $p['sub'] }}</span>
                        </td>
                        <td data-th="Birthday">{{ $p['date']->format('d M') }}</td>
                        <td data-th="Turning">{{ $p['age'] }}</td>
                        <td data-th="When">
                            @if($p['days'] === 0)
                                <span class="tpl-chip is-amber">Today 🎂</span>
                            @elseif($p['days'] === 1)
                                Tomorrow
                            @else
                                in {{ $p['days'] }} days
                            @endif
                        </td>
                        <td data-th="Status">
                            @if($p['sent'])
                                <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i>Card sent</span>
                            @elseif($p['days'] === 0)
                                <span class="tpl-chip is-muted">Pending</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td data-th="Card" class="text-right tpl-cell-actions">
                            @if($birthdayDesigns->count())
                                @php
                                    $primaryId = $defaultBirthdayId && $birthdayDesigns->firstWhere('id', $defaultBirthdayId)
                                        ? $defaultBirthdayId
                                        : $birthdayDesigns->first()->id;
                                    // Route the subject by type: staff cards use staff_id, students use student_id.
                                    $subjectParam = $p['type'] === 'staff' ? ['staff_id' => $p['id']] : ['student_id' => $p['id']];
                                @endphp
                                <div class="btn-group">
                                    <a href="{{ route('school.engagement.designs.preview', ['design' => $primaryId] + $subjectParam) }}"
                                       class="btn btn-sm tpl-btn-ghost" title="Preview &amp; download this {{ $p['type'] }}'s card">
                                        <i class="fas fa-image mr-1"></i> Card
                                    </a>
                                    @if($birthdayDesigns->count() > 1)
                                        <button type="button" class="btn btn-sm tpl-btn-ghost dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-expanded="false">
                                            <span class="sr-only">Choose design</span>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            <h6 class="dropdown-header">Preview with a design</h6>
                                            @foreach($birthdayDesigns as $d)
                                                <a class="dropdown-item" href="{{ route('school.engagement.designs.preview', ['design' => $d->id] + $subjectParam) }}">
                                                    {{ $d->name }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @else
                                <a href="{{ route('school.engagement.designs.create', ['category' => 'birthday_card']) }}" class="text-muted small">Add a design</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-birthday-cake"></i></div>
                            <div class="tpl-empty-title">No birthdays in this window</div>
                        </div>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Recent auto-send run log --}}
<h5 class="mb-2"><i class="fas fa-history mr-1 text-muted"></i> Recent auto-send log</h5>
<div class="tpl-card">
    <div class="tpl-card-body p-0">
        <table class="table tpl-table tpl-table-stack mb-0">
            <thead>
                <tr><th>When</th><th>Type</th><th>Subject</th><th>Channels</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($runs as $run)
                    <tr>
                        <td class="tpl-cell-primary">{{ $run->created_at?->format('d M, H:i') }}</td>
                        <td data-th="Type"><span class="tpl-chip is-indigo">{{ ucfirst($run->kind) }}</span></td>
                        <td data-th="Subject">{{ ucfirst($run->subject_type) }} #{{ $run->subject_id }}</td>
                        <td data-th="Channels">{{ $run->channels_sent ? implode(', ', $run->channels_sent) : '—' }}</td>
                        <td data-th="Status">
                            @php $s = $run->status; @endphp
                            <span class="tpl-chip {{ $s === 'sent' ? 'is-green' : ($s === 'failed' ? 'is-red' : 'is-muted') }}">{{ ucfirst($s) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="tpl-empty"><div class="tpl-empty-sub">No greetings sent yet.</div></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
