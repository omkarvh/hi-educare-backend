@extends('adminlte::page')

@section('title', 'Biometric Devices')

@section('content_header')@stop

@section('content')
{{-- Monitoring and Agent Logs used to be buttons up here; they are tabs now. --}}
@include('school.biometric._header', [
    'activeTab' => 'devices',
    'headerActions' => view('school.biometric.devices._head_actions')->render(),
])

@if(session('success'))
    <x-adminlte-alert theme="success" title="Success" dismissable>
        {{ session('success') }}
    </x-adminlte-alert>
@endif

@php
    $resolveType = function ($d) {
        if (isset($d->push_mode)) {
            if ($d->push_mode === 'push') return 'push';
            if (in_array($d->push_mode, ['ip_camera', 'camera'])) return 'camera';
        }
        return 'agent';
    };
    $typeCounts = ['agent' => 0, 'push' => 0, 'camera' => 0];
    foreach ($devices as $d) { $typeCounts[$resolveType($d)]++; }
@endphp

{{-- Integration modes strip --}}
<div class="bm-hero mb-3">
    <div class="bm-hero-head">
        <h5 class="mb-1"><i class="fas fa-fingerprint mr-2" style="color:var(--tpl-primary);"></i>Unified Hardware Ecosystem</h5>
        <p class="text-muted mb-0">Three ways to connect — tap a mode to learn how it works.</p>
    </div>
    <div class="bm-mode-strip">
        <div class="bm-mode-card" data-toggle="modal" data-target="#deviceSupportModal" role="button">
            <div class="bm-mode-icon is-agent"><i class="fas fa-desktop"></i></div>
            <div class="bm-mode-text">
                <strong>Agent Sync</strong>
                <span>LAN devices & full remote control</span>
            </div>
        </div>
        <div class="bm-mode-card" data-toggle="modal" data-target="#deviceSupportModal" role="button">
            <div class="bm-mode-icon is-push"><i class="fas fa-cloud-upload-alt"></i></div>
            <div class="bm-mode-text">
                <strong>Cloud Push</strong>
                <span>ADMS (iclock) &amp; JSON webhook — no software</span>
            </div>
        </div>
        <div class="bm-mode-card" data-toggle="modal" data-target="#deviceSupportModal" role="button">
            <div class="bm-mode-icon is-camera"><i class="fas fa-video"></i></div>
            <div class="bm-mode-text">
                <strong>IP Cameras</strong>
                <span>RTSP feeds & AI recognition</span>
            </div>
        </div>
    </div>
</div>

@if($devices->isEmpty())
    {{-- Empty state --}}
    <div class="bm-card">
        <div class="text-center py-5 px-3">
            <i class="fas fa-satellite-dish fa-3x mb-3" style="color: var(--tpl-border-strong);"></i>
            <h5 class="mb-2" style="color: #374151;">No hardware connected</h5>
            <p class="text-muted mb-4">Initialize your first biometric terminal or IP camera to begin pulling live attendance data.</p>
            <a href="{{ route('school.biometric.devices.create') }}" class="btn bm-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add First Device
            </a>
        </div>
    </div>
@else

    {{-- Toolbar: search + type pills (with counts) + status pills --}}
    <div class="bm-toolbar mb-3">
        <div class="input-group bm-search">
            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
            <input type="text" id="deviceSearchInput" class="form-control" placeholder="Search by name, IP, or SN...">
        </div>
        <div class="bm-pill-groups">
            <div class="bm-pills" id="bmTypePills">
                <button type="button" class="bm-pill active" data-type="all">
                    All <span class="bm-pill-count">{{ $devices->count() }}</span>
                </button>
                <button type="button" class="bm-pill" data-type="agent">
                    <i class="fas fa-desktop mr-1"></i>Agent <span class="bm-pill-count">{{ $typeCounts['agent'] }}</span>
                </button>
                <button type="button" class="bm-pill" data-type="push">
                    <i class="fas fa-cloud mr-1"></i>Push <span class="bm-pill-count">{{ $typeCounts['push'] }}</span>
                </button>
                <button type="button" class="bm-pill" data-type="camera">
                    <i class="fas fa-video mr-1"></i>Cameras <span class="bm-pill-count">{{ $typeCounts['camera'] }}</span>
                </button>
            </div>
            <div class="bm-pills" id="bmStatusPills">
                <button type="button" class="bm-pill active" data-status="all">Any Status</button>
                <button type="button" class="bm-pill" data-status="online"><span class="bm-dot is-online mr-1"></span>Online</button>
                <button type="button" class="bm-pill" data-status="offline"><span class="bm-dot is-offline mr-1"></span>Offline</button>
            </div>
        </div>
    </div>

    {{-- Device cards --}}
    <div class="bm-device-grid" id="bmDeviceGrid">
        @foreach($devices as $device)
            @php
                $cardType = $resolveType($device);
                $icon = ['agent' => 'fa-desktop', 'push' => 'fa-cloud', 'camera' => 'fa-video'][$cardType];
                $typeLabel = ['agent' => 'Agent Sync', 'push' => 'Cloud Push', 'camera' => 'IP Camera AI'][$cardType];
                $searchText = strtolower(trim($device->name . ' ' . $device->ip_address . ' ' . ($device->serial_number ?? '')));
            @endphp

            <div class="bm-device-card is-{{ $cardType }}"
                 data-type="{{ $cardType }}"
                 data-online="{{ $device->is_online ? '1' : '0' }}"
                 data-search="{{ $searchText }}">

                <div class="bm-card-body">
                    <div class="bm-card-top">
                        <div class="bm-type-icon"><i class="fas {{ $icon }}"></i></div>
                        <span class="bm-type-chip">{{ $typeLabel }}</span>
                    </div>

                    <div class="bm-device-name text-truncate" title="{{ $device->name }}">{{ $device->name }}</div>

                    <div class="bm-meta">
                        <span class="bm-meta-item is-mono"><i class="fas fa-network-wired"></i>{{ $device->ip_address }}:{{ $device->port }}</span>
                        <span class="bm-meta-item"><i class="fas fa-barcode"></i>SN: {{ $device->serial_number ?? 'Unknown' }}</span>
                    </div>

                    <div class="bm-status-row">
                        <span class="bm-status-chip {{ $device->status == 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($device->status) }}</span>
                        <span class="bm-online {{ $device->is_online ? 'is-online' : 'is-offline' }}">
                            <span class="bm-dot {{ $device->is_online ? 'is-online' : 'is-offline' }}"></span>
                            {{ $device->is_online ? 'Online' : 'Offline' }}
                        </span>
                        @if($device->direction === 'push' && $device->push_mode === 'camera')
                            @if($device->is_attendance)
                                <span class="bm-role-chip is-attendance"><i class="fas fa-user-check mr-1"></i>Attendance</span>
                            @endif
                            @if($device->is_monitoring)
                                <span class="bm-role-chip is-monitoring"><i class="fas fa-shield-alt mr-1"></i>Monitoring</span>
                            @endif
                        @endif
                    </div>

                    <div class="bm-sync">
                        <i class="far fa-clock mr-1"></i>
                        @if($device->last_synced_at)
                            Last sync {{ $device->last_synced_at->diffForHumans() }}
                        @else
                            Never synced
                        @endif
                    </div>
                </div>

                <div class="bm-card-footer">
                    <a href="{{ route('school.biometric.devices.control_panel', $device->id) }}" class="btn bm-btn-control">
                        <i class="fas fa-sliders-h mr-1"></i> Control Panel
                    </a>
                    <div class="bm-card-actions">
                        @if($cardType !== 'camera')
                            <a href="{{ route('school.biometric.devices.enroll', $device->id) }}" class="bm-icon-btn" title="Push Users to Device">
                                <i class="fas fa-user-plus"></i>
                            </a>
                        @endif
                        <a href="{{ route('school.biometric.devices.edit', $device->id) }}" class="bm-icon-btn" title="Edit Configuration">
                            <i class="fas fa-cog"></i>
                        </a>
                        <form action="{{ route('school.biometric.devices.destroy', $device->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to permanently delete this device?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bm-icon-btn is-danger" title="Delete Device">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- No results --}}
    <div class="text-center py-4 d-none" id="bmNoResults">
        <i class="fas fa-search fa-2x text-muted mb-2"></i>
        <p class="text-muted">No devices match your filters.</p>
    </div>
@endif

    <!-- Supported Devices Modal -->
    <div class="modal fade" id="deviceSupportModal" tabindex="-1" role="dialog" aria-labelledby="deviceSupportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="deviceSupportModalLabel"><i class="fas fa-fingerprint mr-2"></i> Supported Device Types & Integration Modes</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">

                    <!-- Integration Modes -->
                    <div class="callout callout-info">
                        <h5><i class="fas fa-info-circle mr-1"></i> How Devices Connect</h5>
                        <p class="mb-0">Two ways to connect a fingerprint/face device. <strong>Cloud Push</strong> needs no local software and comes in two protocols: <strong>ADMS (iclock)</strong> — the native, two-way protocol for ZKTeco / eSSL / Realtime — and a <strong>JSON Webhook</strong> for TimeWatch and generic HTTP devices. <strong>Local Agent</strong> is for LAN-only devices that need a PC on site. (IP cameras for AI face recognition are a separate mode.)</p>
                    </div>

                    <div class="row">
                        <!-- Agent Sync Mode -->
                        <div class="col-md-6">
                            <div class="card card-outline card-primary shadow-sm h-100">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="card-title mb-0"><i class="fas fa-desktop mr-1"></i> Mode 1: Agent Sync (Pull Mode)</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">A lightweight <strong>Python/Node.js agent</strong> runs on a local PC/server on the same network as the device. It connects to the device via <strong>ZKTeco SDK (ZK Protocol)</strong>, pulls logs, and sends them to the cloud.</p>

                                    <h6 class="font-weight-bold text-primary mt-3 mb-2"><i class="fas fa-check-circle mr-1"></i> Full Feature Set</h6>
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Real-time log sync</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Remote commands (Reboot, Shutdown, Restart)</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> User list sync from device</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Clear device logs</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Voice test</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Device info / online status</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Template backup & restore</li>
                                    </ul>

                                    <hr>
                                    <h6 class="font-weight-bold text-dark mt-2 mb-2"><i class="fas fa-microchip mr-1"></i> Supported Devices</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="bg-light">
                                                <tr><th>Brand</th><th>Models</th><th>Protocol</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr><td><strong>ZKTeco</strong></td><td>K40, K50, F18, F22, X7, uFace 302, SpeedFace V5L, ProFace X, MB460, IN01-A, iClock series</td><td>ZK Protocol (TCP)</td></tr>
                                                <tr><td><strong>eSSL (Time Watch)</strong></td><td>X990, eFace10, Identix series, Silk Bio-101TC</td><td>ZK Protocol (TCP)</td></tr>
                                                <tr><td><strong>Realtime</strong></td><td>RS-405, T28, T304F, T502, C121-TA</td><td>ZK Protocol (TCP)</td></tr>
                                                <tr><td><strong>Anviz</strong></td><td>EP300, C2 Pro, FaceDeep 3, T5 Pro</td><td>ZK Protocol (TCP)</td></tr>
                                                <tr><td><strong>CAMS</strong></td><td>SuperLog series (ZK-compatible firmware)</td><td>ZK Protocol (TCP)</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="callout callout-warning mt-3 mb-0 py-2">
                                        <small><i class="fas fa-exclamation-triangle mr-1"></i> <strong>Requirement:</strong> Agent PC must be on the <strong>same LAN/network</strong> as the device. Port <code>4370</code> (default) must be accessible.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Push Mode -->
                        <div class="col-md-6">
                            <div class="card card-outline card-success shadow-sm h-100">
                                <div class="card-header bg-success text-white">
                                    <h5 class="card-title mb-0"><i class="fas fa-cloud-upload-alt mr-1"></i> Mode 2: Cloud Push (No Software)</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted">The device connects <strong>directly to the cloud</strong> using its built-in Cloud Server feature — no local PC or agent. It comes in two protocols depending on the brand:</p>

                                    <h6 class="font-weight-bold text-success mt-2 mb-2"><i class="fas fa-bolt mr-1"></i> ADMS / iclock <span class="badge badge-success">Two-way</span></h6>
                                    <p class="text-muted mb-2" style="font-size:.85rem;">ZKTeco · eSSL · Realtime — the native protocol. Recommended for these brands.</p>
                                    <ul class="list-unstyled mb-2">
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Real-time attendance push</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> <strong>Push users TO the device</strong> (enroll from the panel)</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Users &amp; fingerprints sync <strong>FROM</strong> the device</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Remote commands + automatic clock sync</li>
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> No local PC · works over Internet/4G</li>
                                    </ul>

                                    <h6 class="font-weight-bold text-secondary mt-3 mb-2"><i class="fas fa-code mr-1"></i> JSON Webhook <span class="badge badge-secondary">One-way</span></h6>
                                    <p class="text-muted mb-2" style="font-size:.85rem;">TimeWatch · Hikvision · any HTTP device that POSTs JSON.</p>
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-1"><i class="fas fa-check text-success mr-2"></i> Real-time attendance push · no local PC</li>
                                        <li class="mb-1"><i class="fas fa-times text-danger mr-2"></i> <span class="text-muted">One-way — can't push users to the device</span></li>
                                    </ul>
                                    <p class="text-muted mt-2 mb-0" style="font-size:.8rem;"><i class="fas fa-shield-alt mr-1"></i> Smart dedup keeps a real check-in + check-out but drops accidental double-taps. Optional per-device IP allowlist for security.</p>

                                    <hr>
                                    <h6 class="font-weight-bold text-dark mt-2 mb-2"><i class="fas fa-microchip mr-1"></i> Supported Devices</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="bg-light">
                                                <tr><th>Brand</th><th>Models</th><th>Protocol</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr><td><strong>ZKTeco</strong></td><td>K40, SpeedFace V5L, ProFace X, G4, iClock series (ADMS firmware)</td><td>ADMS (iclock)</td></tr>
                                                <tr><td><strong>eSSL</strong></td><td>X990, Silk Bio-101TC, iClock990 (Cloud/ADMS)</td><td>ADMS (iclock)</td></tr>
                                                <tr><td><strong>Realtime</strong></td><td>RS-405, T502F (ADMS firmware)</td><td>ADMS (iclock)</td></tr>
                                                <tr><td><strong>TimeWatch</strong></td><td>Cloud push models with a Push URL setting</td><td>JSON Webhook</td></tr>
                                                <tr><td><strong>Hikvision</strong></td><td>DS-K1T341, DS-K1T671, MinMoe series</td><td>JSON / ISAPI</td></tr>
                                                <tr><td><strong>Any HTTP Device</strong></td><td>Any device that can POST JSON to a custom URL</td><td>JSON Webhook</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="callout callout-success mt-3 mb-0 py-2">
                                        <small><i class="fas fa-globe mr-1"></i> <strong>Requirement:</strong> Device must have <strong>internet access</strong> and support HTTP push to a custom URL. Configure the webhook URL in the device's push settings.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Quick Comparison -->
                    <h5 class="mt-3 mb-3"><i class="fas fa-balance-scale mr-1 text-primary"></i> Quick Comparison</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th>Feature</th>
                                    <th class="text-center"><i class="fas fa-desktop mr-1"></i> Local Agent</th>
                                    <th class="text-center"><i class="fas fa-bolt mr-1"></i> Cloud · ADMS</th>
                                    <th class="text-center"><i class="fas fa-code mr-1"></i> Cloud · JSON</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Local PC/Server Required</td><td class="text-center"><span class="badge badge-warning">Yes</span></td><td class="text-center"><span class="badge badge-success">No</span></td><td class="text-center"><span class="badge badge-success">No</span></td></tr>
                                <tr><td>Attendance Log Sync</td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td></tr>
                                <tr><td>Push Users TO Device</td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-danger">✗</span></td></tr>
                                <tr><td>User Sync FROM Device</td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-danger">✗</span></td></tr>
                                <tr><td>Remote Commands / Time Sync</td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-danger">✗</span></td></tr>
                                <tr><td>Fingerprint Backup</td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-success">✓</span></td><td class="text-center"><span class="badge badge-danger">✗</span></td></tr>
                                <tr><td>Setup Complexity</td><td class="text-center"><span class="badge badge-warning">Medium</span></td><td class="text-center"><span class="badge badge-success">Easy</span></td><td class="text-center"><span class="badge badge-success">Easy</span></td></tr>
                                <tr><td>Best For</td><td class="text-center"><small>LAN-only devices</small></td><td class="text-center"><small>ZKTeco / eSSL / Realtime</small></td><td class="text-center"><small>TimeWatch / generic HTTP</small></td></tr>
                            </tbody>
                        </table>
                    </div>

                    <hr>

                    <!-- How to Choose -->
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card bg-light shadow-sm">
                                <div class="card-body py-3">
                                    <h6 class="font-weight-bold text-primary"><i class="fas fa-thumbs-up mr-1"></i> Choose Agent Sync When:</h6>
                                    <ul class="mb-0 small">
                                        <li>You have a local PC/server that can be always on</li>
                                        <li>You need full remote control (reboot, voice test)</li>
                                        <li>You want to manage user registrations from the dashboard</li>
                                        <li>Your device is on a <strong>LAN without internet</strong></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light shadow-sm">
                                <div class="card-body py-3">
                                    <h6 class="font-weight-bold text-success"><i class="fas fa-thumbs-up mr-1"></i> Choose Cloud Push When: <span class="badge badge-success">Recommended</span></h6>
                                    <ul class="mb-0 small">
                                        <li>No local PC available, or the device is at a remote site</li>
                                        <li>Device has Wi-Fi / LAN with internet access</li>
                                        <li>You have a ZKTeco / eSSL / Realtime device → use <strong>ADMS</strong> for full two-way (punches + push users + time sync)</li>
                                        <li>You want the <strong>simplest setup</strong> with zero local maintenance</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <a href="{{ route('school.biometric.devices.create') }}" class="btn bm-btn-primary">
                        <i class="fas fa-plus mr-1"></i> Add New Device
                    </a>
                </div>
            </div>
        </div>
    </div>

@stop

@push('css')
<style>
    /* ===== Header actions (tpl design language) ===== */
    .bm-page-head { row-gap: 10px; }
    .bm-head-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .bm-btn-primary {
        background: var(--tpl-grad);
        color: #fff !important;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 18px;
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .bm-btn-primary:hover { filter: brightness(1.06); box-shadow: 0 4px 14px var(--tpl-primary-shadow-lg); }
    .bm-btn-ghost {
        background: #fff;
        color: var(--tpl-text-2) !important;
        border: 1px solid var(--tpl-border-strong);
        border-radius: 8px;
        padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .bm-btn-ghost:hover { background: var(--tpl-bg-soft); border-color: var(--tpl-text-muted); }

    /* ===== Generic soft card ===== */
    .bm-card {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
    }

    /* ===== Hero / integration modes strip ===== */
    .bm-hero {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 16px;
    }
    .bm-hero-head h5 { font-weight: 700; color: var(--tpl-text); }
    .bm-hero-head p { font-size: .85rem; }
    .bm-hero-head { margin-bottom: 12px; }
    .bm-mode-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
        gap: 10px;
    }
    .bm-mode-card {
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 12px 14px;
        cursor: pointer;
        background: #fff;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .bm-mode-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }
    .bm-mode-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .bm-mode-icon.is-agent { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-mode-icon.is-push { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-mode-icon.is-camera { background: var(--tpl-violet-soft); color: var(--tpl-violet); }
    .bm-mode-text { display: flex; flex-direction: column; min-width: 0; }
    .bm-mode-text strong { font-size: .9rem; color: var(--tpl-text); }
    .bm-mode-text span { font-size: .78rem; color: var(--tpl-text-3); }

    /* ===== Toolbar ===== */
    .bm-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 10px 12px;
    }
    .bm-search { max-width: 300px; min-width: 200px; flex: 1; }
    .bm-search .input-group-text { background: #fff; border-right: none; color: var(--tpl-text-muted); border-radius: 8px 0 0 8px; }
    .bm-search .form-control { border-left: none; border-radius: 0 8px 8px 0; }
    .bm-search .form-control:focus { box-shadow: none; border-color: #ced4da; }
    .bm-pill-groups { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; }
    .bm-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .bm-pill {
        border: 1px solid var(--tpl-border);
        background: #fff;
        color: var(--tpl-text-2);
        border-radius: 999px;
        padding: 5px 14px;
        font-size: 13px;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .bm-pill:hover { background: var(--tpl-divider); }
    .bm-pill.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }
    .bm-pill-count {
        display: inline-block;
        background: rgba(0,0,0,.08);
        border-radius: 999px;
        padding: 0 7px;
        font-size: 11px;
        margin-left: 4px;
    }
    .bm-pill.active .bm-pill-count { background: rgba(255,255,255,.22); }

    /* ===== Device grid ===== */
    .bm-device-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 290px), 1fr));
        gap: 14px;
        margin-bottom: 1.5rem;
    }

    /* ===== Device card — calm hover, no jumpy transforms ===== */
    .bm-device-card {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .bm-device-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }

    .bm-card-body { padding: 14px 14px 12px; flex: 1; }
    .bm-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .bm-type-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .9rem;
        flex-shrink: 0;
    }
    .bm-device-card.is-agent .bm-type-icon { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-device-card.is-push .bm-type-icon { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-device-card.is-camera .bm-type-icon { background: var(--tpl-violet-soft); color: var(--tpl-violet); }

    .bm-type-chip {
        display: inline-block;
        font-size: .68rem;
        font-weight: 600;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }
    .bm-device-card.is-agent .bm-type-chip { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-device-card.is-push .bm-type-chip { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-device-card.is-camera .bm-type-chip { background: var(--tpl-violet-soft); color: var(--tpl-violet); }

    .bm-device-name {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--tpl-text);
        margin-bottom: 6px;
    }
    .bm-meta { display: flex; flex-direction: column; gap: 2px; margin-bottom: 10px; }
    .bm-meta-item {
        font-size: .8rem;
        color: var(--tpl-text-3);
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
    }
    .bm-meta-item i { color: var(--tpl-text-muted); font-size: .72rem; width: 14px; text-align: center; flex-shrink: 0; }
    .bm-meta-item.is-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }

    .bm-status-row { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 10px; margin-bottom: 10px; }
    .bm-status-chip {
        display: inline-block;
        font-size: .68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        border-radius: 999px;
        padding: 2px 10px;
    }
    .bm-status-chip.is-active { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-status-chip.is-inactive { background: var(--tpl-red-soft); color: var(--tpl-red); }
    .bm-online { font-size: .8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
    .bm-online.is-online { color: var(--tpl-green-2); }
    .bm-online.is-offline { color: var(--tpl-text-muted); }
    .bm-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
    .bm-dot.is-online { background: #10b981; box-shadow: 0 0 6px rgba(16, 185, 129, .6); }
    .bm-dot.is-offline { background: var(--tpl-text-muted); }

    .bm-role-chip {
        display: inline-block;
        font-size: .68rem;
        font-weight: 600;
        border-radius: 999px;
        padding: 2px 10px;
    }
    .bm-role-chip.is-attendance { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-role-chip.is-monitoring { background: var(--tpl-amber-soft); color: var(--tpl-amber); }

    .bm-sync { font-size: .78rem; color: var(--tpl-text-muted); }

    .bm-card-footer {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 10px 12px;
        border-top: 1px solid var(--tpl-divider);
        background: #fff;
    }
    .bm-btn-control {
        flex: 1;
        background: var(--tpl-grad);
        color: #fff !important;
        border: none;
        font-weight: 600;
        font-size: .85rem;
        border-radius: 8px;
        padding: 7px 12px;
        text-align: center;
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .bm-btn-control:hover { filter: brightness(1.06); box-shadow: 0 4px 14px var(--tpl-primary-shadow-lg); }
    .bm-card-actions { display: flex; gap: 2px; flex-shrink: 0; }
    .bm-icon-btn {
        width: 34px;
        height: 34px;
        border: none;
        background: transparent;
        border-radius: 6px;
        color: var(--tpl-text-muted);
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .bm-icon-btn:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .bm-icon-btn.is-danger:hover { background: var(--tpl-red-soft); color: var(--tpl-red); }

    /* ===== Mobile polish ===== */
    @media (max-width: 575.98px) {
        .bm-head-actions { width: 100%; }
        .bm-head-actions .btn { flex: 1 1 auto; text-align: center; padding: 7px 10px; font-size: .82rem; }
        .bm-search { max-width: 100%; }
        .bm-hero { padding: 12px; }
    }
</style>
@endpush

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('deviceSearchInput');
    var grid = document.getElementById('bmDeviceGrid');
    if (!searchInput || !grid) return;

    var cards = grid.querySelectorAll('.bm-device-card');
    var noResults = document.getElementById('bmNoResults');
    var activeType = 'all';
    var activeStatus = 'all';

    function bindPills(containerId, dataKey, onChange) {
        var container = document.getElementById(containerId);
        if (!container) return;
        container.querySelectorAll('.bm-pill').forEach(function(pill) {
            pill.addEventListener('click', function() {
                container.querySelectorAll('.bm-pill').forEach(function(p) { p.classList.remove('active'); });
                pill.classList.add('active');
                onChange(pill.dataset[dataKey]);
                filterDevices();
            });
        });
    }

    bindPills('bmTypePills', 'type', function(v) { activeType = v; });
    bindPills('bmStatusPills', 'status', function(v) { activeStatus = v; });

    function filterDevices() {
        var term = searchInput.value.toLowerCase().trim();
        var visible = 0;

        cards.forEach(function(card) {
            var matchesSearch = !term || card.dataset.search.indexOf(term) !== -1;
            var matchesType = activeType === 'all' || card.dataset.type === activeType;
            var isOnline = card.dataset.online === '1';
            var matchesStatus = activeStatus === 'all' ||
                (activeStatus === 'online' && isOnline) ||
                (activeStatus === 'offline' && !isOnline);

            var show = matchesSearch && matchesType && matchesStatus;
            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });

        if (noResults) noResults.classList.toggle('d-none', visible > 0);
    }

    searchInput.addEventListener('input', filterDevices);
});
</script>
@endpush
