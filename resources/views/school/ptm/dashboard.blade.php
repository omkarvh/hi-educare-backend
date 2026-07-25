@extends('adminlte::page')

@section('title', 'PTM Dashboard')

@section('content_header')@stop

@section('css')
<style>
    .ptm-card { font-family:'Inter',sans-serif; background:#fcfbf9; border-radius:12px; border:1px solid #eae7e1; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:20px; }
    .ptm-stat-card { display:flex; align-items:center; padding:20px; transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
    .ptm-stat-card:hover { transform:translateY(-4px); box-shadow:0 8px 15px rgba(0,0,0,0.05); border-color:#d6d2c4; }
    .ptm-stat-icon { width:48px; height:48px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.4rem; margin-right:15px; flex-shrink:0; }
    .ptm-bg-sky{background:#e0f2fe;color:#0284c7;} .ptm-bg-teal{background:#ccfbf1;color:#0d9488;}
    .ptm-bg-rose{background:#ffe4e6;color:#e11d48;} .ptm-bg-amber{background:#fef3c7;color:#d97706;}
    .ptm-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);} .ptm-bg-emerald{background:#d1fae5;color:#059669;}
    .ptm-bg-slate{background:#f1f5f9;color:#64748b;}
    .ptm-stat-value { font-size:1.7rem; font-weight:800; color:#0f172a; line-height:1.1; margin-top:5px; }
    .ptm-stat-label { font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
    .ptm-stat-sub { font-size:0.75rem; margin-top:4px; }
    .ptm-section-title { font-size:1.1rem; font-weight:700; color:#0f172a; padding:18px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; }
    .ptm-section-title a { font-size:0.8rem; color:#94a3b8; text-decoration:none; }
    .ptm-row { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-bottom:1px solid #f1f5f9; }
    .ptm-row:last-child { border-bottom:none; }
    .ptm-empty { text-align:center; padding:30px 15px; color:#94a3b8; }
    .ptm-empty i { font-size:2.2rem; opacity:0.25; display:block; margin-bottom:8px; }
    .ptm-badge { font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.4px; padding:3px 8px; border-radius:6px; }
    @media (max-width:767px){ .ptm-stat-card{ padding:15px 10px; flex-direction:column; align-items:flex-start; } .ptm-stat-icon{ margin-right:0; margin-bottom:8px; } }
</style>
@stop

@php
    $statusColors = [
        'draft'=>'ptm-bg-slate','scheduled'=>'ptm-bg-sky','notified'=>'ptm-bg-indigo',
        'in_progress'=>'ptm-bg-amber','completed'=>'ptm-bg-emerald','cancelled'=>'ptm-bg-rose',
    ];
@endphp

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'dashboard'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif

<div class="pb-4">
    <div class="row mb-2">
        <div class="col-6 col-lg-3">
            <div class="ptm-card ptm-stat-card h-100">
                <div class="ptm-stat-icon ptm-bg-sky"><i class="fas fa-handshake"></i></div>
                <div>
                    <div class="ptm-stat-label">Meetings This Session</div>
                    <div class="ptm-stat-value">{{ number_format($sessionMeetings) }}</div>
                    <div class="ptm-stat-sub text-muted">{{ number_format($totalMeetings) }} total all-time</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ptm-card ptm-stat-card h-100" style="border-right:4px solid #0284c7;">
                <div class="ptm-stat-icon ptm-bg-indigo"><i class="fas fa-calendar-alt"></i></div>
                <div>
                    <div class="ptm-stat-label">Upcoming Meetings</div>
                    <div class="ptm-stat-value">{{ number_format($upcomingMeetings) }}</div>
                    <div class="ptm-stat-sub text-success">{{ number_format($completedMeetings) }} completed</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ptm-card ptm-stat-card h-100">
                <div class="ptm-stat-icon ptm-bg-emerald"><i class="fas fa-user-check"></i></div>
                <div>
                    <div class="ptm-stat-label">Parent Attendance</div>
                    <div class="ptm-stat-value">{{ $attendancePct }}%</div>
                    <div class="ptm-stat-sub text-muted">{{ number_format($presentInvites) }} of {{ number_format($totalInvites) }} invited</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ptm-card ptm-stat-card h-100">
                <div class="ptm-stat-icon ptm-bg-amber"><i class="fas fa-clipboard-check"></i></div>
                <div>
                    <div class="ptm-stat-label">Open Follow-ups</div>
                    <div class="ptm-stat-value">{{ number_format($openFollowups) }}</div>
                    <div class="ptm-stat-sub text-muted">
                        @if($feedbackAvg !== null)
                            Feedback {{ $feedbackAvg }}/5 ({{ number_format($feedbackCount) }})
                        @else
                            {{ number_format($feedbackCount) }} feedback received
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Remark completion bar --}}
    <div class="ptm-card p-3 mb-3">
        <div class="d-flex justify-content-between mb-1" style="font-size:0.85rem;font-weight:600;color:#475569;">
            <span><i class="fas fa-comment-dots mr-1 text-muted"></i> Remark completion (this session)</span>
            <span>{{ $remarkPct }}%</span>
        </div>
        <div class="progress" style="height:10px;border-radius:6px;">
            <div class="progress-bar bg-info" role="progressbar" style="width: {{ $remarkPct }}%"></div>
        </div>
        <div class="text-muted mt-1" style="font-size:0.72rem;">{{ number_format($remarkedStudents) }} students with remarks</div>
    </div>

    <div class="row">
        {{-- Upcoming --}}
        <div class="col-lg-6">
            <div class="ptm-card">
                <div class="ptm-section-title">
                    Upcoming Meetings
                    @can('ptm.meeting.manage')<a href="{{ route('school.ptm.meetings.index') }}">View all</a>@endcan
                </div>
                @forelse($upcomingList as $m)
                    <div class="ptm-row">
                        <div>
                            <div style="font-weight:600;color:#0f172a;">{{ $m->title }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">
                                {{ $m->meeting_date?->format('d M Y') }}
                                @if($m->start_time) · {{ \Illuminate\Support\Carbon::parse($m->start_time)->format('h:i A') }}@endif
                                · {{ $m->scope === 'school' ? 'Whole school' : (($m->schoolClass->name ?? '—') . ($m->section ? ' / '.$m->section->name : '')) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="ptm-badge {{ $statusColors[$m->status] ?? 'ptm-bg-slate' }}">{{ str_replace('_',' ',$m->status) }}</span>
                            <div class="text-muted" style="font-size:0.72rem;margin-top:3px;">{{ $m->invitations_count }} invited</div>
                        </div>
                    </div>
                @empty
                    <div class="ptm-empty"><i class="fas fa-calendar-plus"></i>No upcoming meetings scheduled.</div>
                @endforelse
            </div>
        </div>

        {{-- Recent + status breakdown --}}
        <div class="col-lg-6">
            <div class="ptm-card">
                <div class="ptm-section-title">Recent Meetings</div>
                @forelse($recentList as $m)
                    <div class="ptm-row">
                        <div>
                            <div style="font-weight:600;color:#0f172a;">{{ $m->title }}</div>
                            <div class="text-muted" style="font-size:0.78rem;">{{ $m->meeting_date?->format('d M Y') }} · {{ $m->invitations_count }} invited · {{ $m->remarks_count }} remarks</div>
                        </div>
                        <span class="ptm-badge {{ $statusColors[$m->status] ?? 'ptm-bg-slate' }}">{{ str_replace('_',' ',$m->status) }}</span>
                    </div>
                @empty
                    <div class="ptm-empty"><i class="fas fa-history"></i>No past meetings yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@stop
