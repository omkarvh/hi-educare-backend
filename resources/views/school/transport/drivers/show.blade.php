@extends('adminlte::page')

@section('title', $driver->name)

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head no-print">
        <div>
            <h3 class="mb-0">{{ $driver->name }}</h3>
            <small class="text-muted">Driver ID {{ $driver->login_code }}</small>
        </div>
        <div class="tpl-head-actions">
            <button type="button" class="btn tpl-btn-ghost" onclick="window.print()">
                <i class="fas fa-print mr-1"></i> Print card
            </button>
            <a href="{{ route('school.transport.drivers.edit', $driver) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-pen mr-1"></i> Edit
            </a>
            <a href="{{ route('school.transport.drivers.index') }}" class="btn tpl-btn-primary">
                <i class="fas fa-arrow-left mr-1"></i> Back to drivers
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes.
     Layout only — colours come from tpl tokens. --}}
<style>
    .drv-id-label { font-size: 12px; color: var(--tpl-text-3); letter-spacing: 1px; }
    .drv-id { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 30px; font-weight: 700;
              letter-spacing: 3px; color: var(--tpl-text); }
    .drv-qr svg { width: 210px; height: 210px; }
    .drv-steps { counter-reset: s; list-style: none; padding-left: 0; margin: 0; }
    .drv-steps li { counter-increment: s; position: relative; padding-left: 30px; margin-bottom: 8px;
                    font-size: 13px; color: var(--tpl-text-2); }
    .drv-steps li::before {
        content: counter(s); position: absolute; left: 0; top: 1px; width: 21px; height: 21px;
        border-radius: 50%; background: var(--tpl-primary-soft); color: var(--tpl-primary);
        font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center;
    }
    .drv-dev { border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); padding: 10px 12px; margin-bottom: 8px; }
    .drv-dev:last-child { margin-bottom: 0; }
    .drv-dev.is-revoked { opacity: .55; }
    .drv-sub { font-size: 12px; color: var(--tpl-text-3); }
    @media print {
        .no-print, .main-header, .main-sidebar, .main-footer, .content-header { display: none !important; }
        .content-wrapper { margin-left: 0 !important; }
        .tpl-card { break-inside: avoid; }
    }
</style>

<div class="row">
    {{-- Sign-in card: the ONLY thing a driver ever needs to be given. --}}
    <div class="col-lg-5">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-qrcode"></i> Driver sign-in</h5>
                <div class="tpl-card-chips">
                    @if($driver->hasPin())
                        <span class="tpl-chip is-green">PIN set</span>
                    @else
                        <span class="tpl-chip is-blue">Setup pending</span>
                    @endif
                </div>
            </div>
            <div class="tpl-card-body text-center">
                <div class="drv-id-label">DRIVER ID</div>
                <div class="drv-id mb-3">{{ $driver->login_code }}</div>

                @if($driver->enrolmentTokenIsValid())
                    <div class="drv-qr d-inline-block mb-2">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(210)->margin(0)->errorCorrection('M')->generate($driver->enrolment_token) !!}
                    </div>
                    <div class="drv-sub">
                        Setup QR — valid until {{ $driver->enrolment_token_expires_at->format('d M Y, h:i A') }}
                    </div>
                @else
                    <div class="tpl-banner is-warning mb-0">
                        No valid setup QR. Issue a new one below if the driver still has to set up their PIN.
                    </div>
                @endif
            </div>
            <div class="tpl-card-foot">
                <ol class="drv-steps">
                    <li>Open the driver app and tap <strong>Set it up</strong>.</li>
                    <li>Scan the QR above (or type the setup code).</li>
                    <li>The driver chooses their own PIN — do not choose it for them.</li>
                    <li>From then on they sign in with the Driver ID and that PIN.</li>
                </ol>
            </div>
        </div>

        <div class="tpl-card no-hover no-print">
            <div class="tpl-card-body">
                <form action="{{ route('school.transport.drivers.enrolment', $driver) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn tpl-btn-ghost">
                        <i class="fas fa-qrcode mr-1"></i> Issue new setup QR
                    </button>
                </form>

                <form action="{{ route('school.transport.drivers.reset-pin', $driver) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Clear this driver\'s PIN? They will be signed out everywhere and must scan a new setup QR.');">
                    @csrf
                    <button type="submit" class="btn tpl-btn-ghost">
                        <i class="fas fa-key mr-1"></i> Reset PIN
                    </button>
                </form>

                <p class="drv-sub mt-2 mb-0">
                    Issuing a new setup QR immediately stops the previous one working.
                </p>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-user"></i> Details</h5>
                <div class="tpl-card-chips">
                    <span class="tpl-chip {{ ['active' => 'is-green', 'suspended' => 'is-amber', 'left' => 'is-muted'][$driver->status] ?? 'is-muted' }}">
                        {{ \App\Models\TransportDriver::STATUSES[$driver->status] ?? $driver->status }}
                    </span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <tbody>
                        <tr>
                            <th style="width:190px;">Assigned bus</th>
                            <td>
                                @if($driver->vehicle)
                                    {{ $driver->vehicle->vehicle_number }}
                                @else
                                    <span class="tpl-chip is-amber">No bus assigned — cannot send tracking</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th>Mobile number</th><td>{{ $driver->phone ?: '—' }}</td></tr>
                        <tr><th>Alternate number</th><td>{{ $driver->alt_phone ?: '—' }}</td></tr>
                        <tr>
                            <th>Licence</th>
                            <td>
                                {{ $driver->licence_number ?: '—' }}
                                @if($driver->licence_expiry)
                                    @if($driver->licence_expiry->isPast())
                                        <span class="tpl-chip is-red ml-1">Expired {{ $driver->licence_expiry->format('d M Y') }}</span>
                                    @else
                                        <span class="drv-sub">(valid till {{ $driver->licence_expiry->format('d M Y') }})</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        <tr><th>Blood group</th><td>{{ $driver->blood_group ?: '—' }}</td></tr>
                        <tr><th>Emergency contact</th><td>{{ $driver->emergency_contact ?: '—' }}</td></tr>
                        <tr>
                            <th>App screen</th>
                            <td>
                                {{ \App\Models\TransportDriver::APP_MODES[$driver->effectiveAppMode()] ?? $driver->effectiveAppMode() }}
                                @if(blank($driver->app_mode))<span class="drv-sub">(school default)</span>@endif
                            </td>
                        </tr>
                        <tr><th>Last signed in</th><td>{{ $driver->last_login_at ? $driver->last_login_at->format('d M Y, h:i A') : 'Never' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tpl-card no-hover no-print">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-mobile-alt"></i> Devices</h5>
                <span class="drv-sub">{{ $driver->devices->whereNull('revoked_at')->count() }} active</span>
            </div>
            <div class="tpl-card-body">
                @forelse($driver->devices as $device)
                    <div class="drv-dev {{ $device->isRevoked() ? 'is-revoked' : '' }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong>{{ $device->model ?: 'Unknown device' }}</strong>
                                <span class="drv-sub">{{ $device->platform }} · app {{ $device->app_version ?: '—' }}</span>
                                <div class="drv-sub">
                                    @if($device->isRevoked())
                                        Signed out {{ $device->revoked_at->diffForHumans() }}
                                    @else
                                        Last seen {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() : 'never' }}
                                    @endif
                                </div>
                            </div>
                            @unless($device->isRevoked())
                                <form action="{{ route('school.transport.drivers.devices.revoke', [$driver, $device]) }}" method="POST"
                                      onsubmit="return confirm('Sign this device out? The driver will have to sign in again.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tpl-icon-btn is-danger" title="Sign this device out">
                                        <i class="fas fa-sign-out-alt"></i>
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="tpl-empty">
                        <div class="tpl-empty-ico"><i class="fas fa-mobile-alt"></i></div>
                        <div class="tpl-empty-title">No device signed in yet</div>
                        <div class="tpl-empty-sub">The driver has not finished setup on a phone.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@stop
