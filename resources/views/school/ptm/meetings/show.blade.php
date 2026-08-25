@extends('adminlte::page')

@section('title', 'PTM — ' . $meeting->title)

@section('content_header')@stop

@php
    $statusBadge = [
        'draft'=>'secondary','scheduled'=>'info','notified'=>'primary',
        'in_progress'=>'warning','completed'=>'success','cancelled'=>'danger',
    ];
    $attBadge = ['pending'=>'secondary','present'=>'success','absent'=>'danger','rescheduled'=>'warning'];
@endphp

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible mt-3"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible mt-3"><button type="button" class="close" data-dismiss="alert">×</button><i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}</div>
@endif

<div class="d-flex justify-content-between align-items-start mt-3 mb-3">
    <div>
        <h3 class="mb-1" style="font-weight:700;color:#0f172a;">
            {{ $meeting->title }}
            <span class="badge badge-{{ $statusBadge[$meeting->status] ?? 'secondary' }} ml-2" style="font-size:0.7rem;vertical-align:middle;">{{ ucfirst(str_replace('_',' ',$meeting->status)) }}</span>
        </h3>
        <div class="text-muted" style="font-size:0.88rem;">
            <i class="far fa-calendar mr-1"></i>{{ $meeting->meeting_date?->format('l, d M Y') }}
            @if($meeting->start_time) · <i class="far fa-clock mr-1"></i>{{ \Illuminate\Support\Carbon::parse($meeting->start_time)->format('h:i A') }}@if($meeting->end_time) – {{ \Illuminate\Support\Carbon::parse($meeting->end_time)->format('h:i A') }}@endif @endif
            · {{ ucfirst($meeting->mode) }}
            · {{ $meeting->scope === 'school' ? 'Whole school' : (($meeting->schoolClass->name ?? '—') . ($meeting->section ? ' / '.$meeting->section->name : ' (all sections)')) }}
        </div>
    </div>
    <div class="text-right">
        <a href="{{ route('school.ptm.meetings.edit', $meeting) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit mr-1"></i> Edit</a>
        <form action="{{ route('school.ptm.meetings.roster', $meeting) }}" method="POST" class="d-inline">
            @csrf
            <button class="btn btn-sm btn-dark"><i class="fas fa-sync-alt mr-1"></i> {{ $summary['invited'] ? 'Refresh' : 'Build' }} Roster</button>
        </form>
        @if($summary['invited'] > 0 && !in_array($meeting->status, ['completed', 'cancelled'], true))
            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#sendInvitesModal">
                <i class="fas fa-paper-plane mr-1"></i> Send Invitations
            </button>
        @endif
        @canany(['ptm.attendance.manage', 'ptm.remark.manage'])
            <a href="{{ route('school.ptm.record.show', $meeting) }}" class="btn btn-sm btn-success"><i class="fas fa-clipboard-check mr-1"></i> Record</a>
        @endcanany
    </div>
</div>

@if($meeting->description)
    <div class="alert alert-light border" style="font-size:0.88rem;"><i class="fas fa-info-circle text-muted mr-1"></i>{{ $meeting->description }}</div>
@endif
@if($meeting->mode !== 'in_person' && $meeting->online_link)
    <div class="mb-3" style="font-size:0.88rem;"><i class="fas fa-video text-info mr-1"></i><a href="{{ $meeting->online_link }}" target="_blank" rel="noopener">{{ $meeting->online_link }}</a></div>
@endif

{{-- Summary tiles --}}
<div class="row mb-2">
    @foreach([
        ['Invited',$summary['invited'],'users','info'],
        ['Present',$summary['present'],'user-check','success'],
        ['Absent',$summary['absent'],'user-times','danger'],
        ['Pending',$summary['pending'],'user-clock','secondary'],
        ['Remarked',$summary['remarked'],'comment-dots','primary'],
        ['Follow-ups',$summary['followups'],'clipboard-check','warning'],
    ] as [$label,$value,$icon,$color])
        <div class="col-6 col-md-2 mb-2">
            <div class="card text-center shadow-sm mb-0">
                <div class="card-body py-3">
                    <i class="fas fa-{{ $icon }} text-{{ $color }} mb-1"></i>
                    <div style="font-size:1.4rem;font-weight:800;color:#0f172a;">{{ number_format($value) }}</div>
                    <div class="text-muted" style="font-size:0.68rem;text-transform:uppercase;letter-spacing:.4px;">{{ $label }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Roster --}}
<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Guardian Roster</strong> <span class="text-muted">({{ $summary['invited'] }})</span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr>
                        <th class="pl-3">#</th>
                        <th>Student</th>
                        <th>Adm/Roll</th>
                        <th>Guardian Phone</th>
                        <th>Slot</th>
                        <th>Notified</th>
                        <th>Attendance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invitations as $i => $inv)
                        <tr>
                            <td class="pl-3 text-muted">{{ $invitations->firstItem() + $i }}</td>
                            <td style="font-weight:600;color:#0f172a;">{{ trim(($inv->student->first_name ?? '') . ' ' . ($inv->student->last_name ?? '')) ?: '—' }}</td>
                            <td style="font-size:0.82rem;">{{ $inv->student->admission_no ?? '—' }} / {{ $inv->student->roll_no ?? '—' }}</td>
                            <td style="font-size:0.85rem;">{{ $inv->guardian_phone ?: '—' }}</td>
                            <td style="font-size:0.85rem;">{{ $inv->slot_time ? \Illuminate\Support\Carbon::parse($inv->slot_time)->format('h:i A') : '—' }}</td>
                            <td>
                                @if($inv->notified_at)
                                    <span class="badge badge-success" title="{{ $inv->notified_at }}">Sent</span>
                                @else
                                    <span class="badge badge-light text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $attBadge[$inv->attendance_status] ?? 'secondary' }}">{{ ucfirst($inv->attendance_status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-user-friends fa-2x d-block mb-2" style="opacity:.25;"></i>
                            No guardians on the roster yet. Click <strong>Build Roster</strong> to pull enrolled students.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($invitations->hasPages())
        <div class="card-footer bg-white">{{ $invitations->links() }}</div>
    @endif
</div>

@php $cur = $invitePreview['currency'] === 'INR' ? '₹' : ($invitePreview['currency'].' '); @endphp
@if($invitePreview['already_notified'] > 0)
    <div class="alert alert-light border mt-3" style="font-size:0.85rem;">
        <i class="fas fa-check-circle text-success mr-1"></i> {{ $invitePreview['already_notified'] }} guardian(s) already invited.
        @if($invitePreview['pending'] > 0) {{ $invitePreview['pending'] }} still pending — use <strong>Send Invitations</strong>.@endif
    </div>
@endif

<a href="{{ route('school.ptm.meetings.index') }}" class="btn btn-default mt-3"><i class="fas fa-arrow-left mr-1"></i> Back to meetings</a>

{{-- Send Invitations modal with wallet cost preview + hard-block --}}
<div class="modal fade" id="sendInvitesModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-paper-plane text-primary mr-2"></i>Send PTM Invitations</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        @php $r = $invitePreview['reason']; @endphp
        @if($r === 'not_configured')
            <div class="alert alert-warning mb-0">
                <i class="fas fa-exclamation-triangle mr-1"></i> PTM notifications aren't configured yet.
                Enable a channel for <strong>“Parent–Teacher Meeting”</strong> in
                <a href="{{ route('school.settings.notifications') }}">Settings → Notifications</a> first.
            </div>
        @elseif($r === 'no_channel_enabled')
            <div class="alert alert-warning mb-0">
                <i class="fas fa-exclamation-triangle mr-1"></i> No delivery channel is enabled for PTM invitations.
                Turn on Email, SMS, WhatsApp or Push in <a href="{{ route('school.settings.notifications') }}">Settings → Notifications</a>.
            </div>
        @elseif($r === 'no_pending_recipients')
            <div class="alert alert-info mb-0"><i class="fas fa-info-circle mr-1"></i> Every guardian on the roster has already been invited.</div>
        @elseif($r === 'meeting_closed')
            <div class="alert alert-secondary mb-0"><i class="fas fa-lock mr-1"></i> This meeting is {{ $meeting->status }} — invitations can no longer be sent.</div>
        @else
            <p class="mb-2">Inviting <strong>{{ $invitePreview['pending'] }}</strong> guardian(s) pending notification.</p>
            <table class="table table-sm mb-2">
                <tbody>
                    <tr><td>Paid recipients (with phone)</td><td class="text-right">{{ $invitePreview['phone_recipients'] }}</td></tr>
                    @forelse($invitePreview['channels'] as $ch => $rate)
                        <tr><td>{{ strtoupper($ch) }} rate / message</td><td class="text-right">{{ $cur }}{{ number_format($rate, 2) }}</td></tr>
                    @empty
                        @if(empty($invitePreview['unpriced_channels']))
                            {{-- Only claim "free" when nothing billable is unpriced — an
                                 unpriced billable channel is an unknown cost, not a zero one. --}}
                            <tr><td colspan="2" class="text-success"><i class="fas fa-gift mr-1"></i> Only free channels (email/push) — no wallet charge.</td></tr>
                        @endif
                    @endforelse
                    @foreach($invitePreview['unpriced_channels'] as $ch)
                        <tr class="text-danger"><td>{{ strtoupper($ch) }} rate / message</td><td class="text-right">not configured</td></tr>
                    @endforeach
                    @if(!empty($invitePreview['channels']))
                        <tr><td>Cost per recipient</td><td class="text-right">{{ $cur }}{{ number_format($invitePreview['per_recipient'], 2) }}</td></tr>
                        <tr class="font-weight-bold"><td>Estimated total</td><td class="text-right">{{ $cur }}{{ number_format($invitePreview['total'], 2) }}</td></tr>
                    @endif
                    <tr><td>Wallet balance</td><td class="text-right">{{ $cur }}{{ number_format($invitePreview['balance'], 2) }}</td></tr>
                </tbody>
            </table>

            @if($r === 'unpriced_channel')
                {{-- Billable channel with no active rate card: the total is NOT an
                     upper bound, so we must not offer "top up" as the remedy. --}}
                <div class="alert alert-danger mb-0">
                    <i class="fas fa-ban mr-1"></i>
                    {{ implode(' and ', array_map('strtoupper', $invitePreview['unpriced_channels'])) }}
                    will be charged to your wallet, but no active rate is configured, so the cost
                    can't be worked out. <strong>No messages will be sent.</strong>
                    Ask the platform administrator to set a rate card for this channel.
                </div>
            @elseif($invitePreview['affordable'])
                @if($invitePreview['total'] > 0)
                    <div class="alert alert-light border py-2 mb-0" style="font-size:0.82rem;">
                        <i class="fas fa-info-circle text-muted mr-1"></i> {{ $cur }}{{ number_format($invitePreview['total'], 2) }} will be debited from your communication wallet. Email/push are free.
                    </div>
                @endif
            @else
                <div class="alert alert-danger mb-0">
                    <i class="fas fa-ban mr-1"></i> Your wallet can't cover the full batch ({{ $cur }}{{ number_format($invitePreview['total'], 2) }}).
                    <strong>No messages will be sent</strong> until you top up.
                    <a href="{{ route('school.comms.index') }}" class="alert-link">Top up wallet →</a>
                </div>
            @endif
        @endif
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        @if($invitePreview['sendable'])
            <form action="{{ route('school.ptm.meetings.invitations', $meeting) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Send to {{ $invitePreview['pending'] }} guardian(s)</button>
            </form>
        @endif
      </div>
    </div>
  </div>
</div>
@stop
