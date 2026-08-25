@extends('adminlte::page')

@section('title', 'Gate Pass ' . $gatePass->pass_no)

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h3 class="mb-0">{{ $gatePass->pass_no }}</h3>
        <small class="text-muted">{{ \App\Models\GatePass::TYPES[$gatePass->pass_type] ?? 'Gate pass' }}</small>
    </div>
    <div>
        <span class="badge badge-{{ $gatePass->statusColor() }} p-2">{{ $gatePass->statusLabel() }}</span>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user-graduate"></i> {{ $gatePass->subjectName() }}</h5>
            </div>
            <div class="tpl-card-body">
                <dl class="row mb-0">
                    @if($gatePass->isStudentPass())
                        <dt class="col-sm-4 text-muted">Class</dt>
                        <dd class="col-sm-8">{{ trim(($gatePass->schoolClass?->name ?? '') . ' ' . ($gatePass->section?->name ?? '')) ?: '—' }}</dd>
                        <dt class="col-sm-4 text-muted">Admission no</dt>
                        <dd class="col-sm-8">{{ $gatePass->student?->admission_no ?? '—' }}</dd>
                    @endif
                    <dt class="col-sm-4 text-muted">Reason</dt>
                    <dd class="col-sm-8">{{ $gatePass->reasonLabel() }}</dd>
                    @if($gatePass->reason_text)
                        <dt class="col-sm-4 text-muted">Note</dt>
                        <dd class="col-sm-8">{{ $gatePass->reason_text }}</dd>
                    @endif
                    <dt class="col-sm-4 text-muted">Expected out</dt>
                    <dd class="col-sm-8">{{ $gatePass->exit_expected_at?->format('d M Y, h:i A') ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted">Actually out</dt>
                    <dd class="col-sm-8">
                        {{ $gatePass->gate_out_at?->format('d M Y, h:i A') ?? '—' }}
                        @if($gatePass->gateOutBy) <small class="text-muted">by {{ $gatePass->gateOutBy->name }}</small> @endif
                    </dd>
                    <dt class="col-sm-4 text-muted">Back in</dt>
                    <dd class="col-sm-8">
                        {{ $gatePass->gate_in_at?->format('d M Y, h:i A') ?? ($gatePass->is_return_expected ? 'Expected' : 'Not expected back today') }}
                    </dd>
                    <dt class="col-sm-4 text-muted">Gate</dt>
                    <dd class="col-sm-8">{{ $gatePass->gate_name ?? '—' }}</dd>
                    <dt class="col-sm-4 text-muted">Attendance</dt>
                    <dd class="col-sm-8">
                        {{ \App\Models\GatePass::EFFECTS[$gatePass->attendance_effect] ?? $gatePass->attendance_effect }}
                        @if($gatePass->attendance_applied)
                            <span class="badge badge-success ml-1">applied</span>
                        @endif
                    </dd>
                    @if($gatePass->rejection_reason)
                        <dt class="col-sm-4 text-muted">Rejected because</dt>
                        <dd class="col-sm-8">{{ $gatePass->rejection_reason }}</dd>
                    @endif
                    @if($gatePass->notes)
                        <dt class="col-sm-4 text-muted">Notes</dt>
                        <dd class="col-sm-8">{{ $gatePass->notes }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        @if($gatePass->isStudentPass())
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user-shield"></i> Collected by</h5>
            </div>
            <div class="tpl-card-body">
                <div class="d-flex">
                    <div class="mr-3">
                        @if($gatePass->escort_photo)
                            <img src="{{ \App\Support\Media::url($gatePass->escort_photo) }}" alt="Escort photo"
                                 style="width:88px;height:100px;object-fit:cover;border:1px solid #ddd;border-radius:4px;">
                        @else
                            <div style="width:88px;height:100px;border:1px dashed #ccc;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#999;font-size:11px;">No photo</div>
                        @endif
                    </div>
                    <dl class="row mb-0 flex-grow-1">
                        <dt class="col-sm-4 text-muted">Name</dt>
                        <dd class="col-sm-8">{{ $gatePass->escort_name ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted">Relation</dt>
                        <dd class="col-sm-8">{{ $gatePass->escort_relation ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted">Mobile</dt>
                        <dd class="col-sm-8">{{ $gatePass->escort_phone ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted">ID proof</dt>
                        <dd class="col-sm-8">{{ $gatePass->escort_id_proof ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-bolt"></i> Actions</h5>
            </div>
            <div class="tpl-card-body">
                <a href="{{ route('school.front-office.gate-passes.pass', $gatePass) }}" target="_blank"
                   class="btn tpl-btn-ghost btn-block mb-2"><i class="fas fa-print mr-1"></i> Print pass</a>

                @can('frontoffice.gatepass.approve')
                    @if($gatePass->canBeApproved())
                        <form action="{{ route('school.front-office.gate-passes.approve', $gatePass) }}" method="POST" class="mb-2">
                            @csrf
                            <button class="btn btn-success btn-block"><i class="fas fa-check mr-1"></i> Approve</button>
                        </form>
                        <form action="{{ route('school.front-office.gate-passes.reject', $gatePass) }}" method="POST" class="mb-2">
                            @csrf
                            <div class="input-group">
                                <input type="text" name="rejection_reason" class="form-control" placeholder="Reason for rejecting" required>
                                <div class="input-group-append">
                                    <button class="btn btn-outline-danger">Reject</button>
                                </div>
                            </div>
                        </form>
                    @endif
                @endcan

                @can('frontoffice.gatepass.verify')
                    @if($gatePass->canGoOut())
                        <form action="{{ route('school.front-office.gate-passes.mark-out', $gatePass) }}" method="POST" class="mb-2"
                              onsubmit="return confirm('Mark this person as having left the campus? This also revises today\'s attendance.')">
                            @csrf
                            <button class="btn btn-primary btn-block"><i class="fas fa-sign-out-alt mr-1"></i> Mark out at gate</button>
                        </form>
                    @endif
                    @if($gatePass->canComeBack())
                        <form action="{{ route('school.front-office.gate-passes.mark-in', $gatePass) }}" method="POST" class="mb-2">
                            @csrf
                            <button class="btn btn-success btn-block"><i class="fas fa-sign-in-alt mr-1"></i> Mark back in</button>
                        </form>
                    @endif
                @endcan

                @can('frontoffice.gatepass.manage')
                    @if(!in_array($gatePass->status, [\App\Models\GatePass::STATUS_OUT, \App\Models\GatePass::STATUS_RETURNED, \App\Models\GatePass::STATUS_CANCELLED], true))
                        <form action="{{ route('school.front-office.gate-passes.cancel', $gatePass) }}" method="POST"
                              onsubmit="return confirm('Cancel this gate pass?')">
                            @csrf
                            <button class="btn tpl-btn-ghost btn-block text-danger"><i class="fas fa-ban mr-1"></i> Cancel pass</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-history"></i> Trail</h5>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted small">Append-only. This is the record an inquiry reads.</p>
                <ul class="list-unstyled mb-0">
                    @forelse($gatePass->events as $event)
                        <li class="mb-3 pl-3" style="border-left:2px solid #e2e8f0;">
                            <div><strong>{{ $event->label() }}</strong></div>
                            <div class="text-muted small">
                                {{ $event->occurred_at?->format('d M Y, h:i A') ?? '—' }}
                                @if($event->actor) · {{ $event->actor->name }} @endif
                            </div>
                            @if(!empty($event->meta))
                                <div class="text-muted small">
                                    @foreach($event->meta as $key => $value)
                                        <span class="mr-2">{{ $key }}: {{ is_scalar($value) ? var_export($value, true) : json_encode($value) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">No events recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<a href="{{ route('school.front-office.gate-passes.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back to register</a>
@stop
