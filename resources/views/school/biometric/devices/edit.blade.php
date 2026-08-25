@extends('adminlte::page')

@section('title', 'Edit Biometric Device')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between bm-page-head">
    <div>
        <h3 class="mb-0">Edit Device</h3>
        <small class="text-muted">{{ $device->name }}</small>
    </div>
    <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Devices
    </a>
</div>
@stop

@section('content')
    <form action="{{ route('school.biometric.devices.update', $device->id) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Section 1: Device Details --}}
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-cog"></i> Device Details</h5>
                <div class="bm-card-chips">
                    <span class="bm-chip {{ $device->status == 'active' ? 'is-green' : 'is-red' }}">{{ ucfirst($device->status) }}</span>
                    @php $modeChip = ['agent' => 'is-blue', 'push' => 'is-green', 'camera' => 'is-violet'][$device->push_mode] ?? 'is-blue'; @endphp
                    <span class="bm-chip {{ $modeChip }}">{{ ucfirst($device->push_mode) }} Mode</span>
                </div>
            </div>
            <div class="bm-card-body bm-form">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Device Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $device->name) }}" required>
                        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="serial_number">Serial Number</label>
                        <input type="text" name="serial_number" id="serial_number" class="form-control @error('serial_number') is-invalid @enderror" value="{{ old('serial_number', $device->serial_number) }}">
                        @error('serial_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3 bm-field-col">
                        <label for="ip_address">IP Address <span class="text-danger" id="ip_req">*</span> <small class="text-muted" id="ip_opt" style="display:none;">(LAN only — not needed for cloud)</small></label>
                        <input type="text" name="ip_address" id="ip_address" class="form-control @error('ip_address') is-invalid @enderror" value="{{ old('ip_address', $device->ip_address) }}" required>
                        @error('ip_address') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3 bm-field-col">
                        <label for="port">Port <span class="text-danger" id="port_req">*</span></label>
                        <input type="number" name="port" id="port" class="form-control @error('port') is-invalid @enderror" value="{{ old('port', $device->port) }}" required>
                        @error('port') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Optional IP allowlist — main defence for serial-authenticated ADMS --}}
                <div class="row" id="allowed_ips_row" style="{{ $device->push_mode === 'push' ? '' : 'display:none;' }}">
                    <div class="col-md-12 mb-3">
                        <label for="allowed_ips">Allowed IPs <small class="text-muted">(optional, recommended for ADMS)</small></label>
                        <input type="text" name="allowed_ips" id="allowed_ips" class="form-control" value="{{ old('allowed_ips', $device->allowed_ips) }}" placeholder="e.g. 203.0.113.9, 192.168.1.0/24">
                        <small class="text-muted">Only accept punches from these IPs / CIDR ranges. Leave empty to allow any. Use your school's static public IP for the strongest protection.</small>
                    </div>
                </div>

                {{-- Brand — for Cloud Push devices; decides ADMS (iclock) vs JSON webhook --}}
                <div class="row" id="brand_row" style="{{ $device->push_mode === 'push' ? '' : 'display:none;' }}">
                    <div class="col-md-12 mb-3">
                        <label for="brand">Device Brand</label>
                        <select name="brand" id="brand" class="custom-select">
                            <option value="">— Generic (JSON webhook) —</option>
                            @foreach(config('biometric_devices.brands', []) as $key => $b)
                                @continue(($b['protocol'] ?? '') === 'agent')
                                <option value="{{ $key }}" {{ $device->brand == $key ? 'selected' : '' }}>
                                    {{ $b['label'] }} — {{ $b['protocol'] === 'iclock' ? 'ADMS / iclock' : 'JSON webhook' }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">ZKTeco / eSSL / Realtime use ADMS (iclock); others use the JSON webhook.</small>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3 mb-md-0">
                        <label for="direction">Direction</label>
                        <select name="direction" id="direction" class="custom-select">
                            <option value="auto" {{ $device->direction == 'auto' ? 'selected' : '' }}>Auto (Status Key)</option>
                            <option value="in" {{ $device->direction == 'in' ? 'selected' : '' }}>Check-IN Only</option>
                            <option value="out" {{ $device->direction == 'out' ? 'selected' : '' }}>Check-OUT Only</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3 mb-md-0">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="custom-select">
                            <option value="active" {{ $device->status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $device->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="push_mode">Sync Mode</label>
                        <select name="push_mode" id="push_mode" class="custom-select">
                            <option value="agent" {{ $device->push_mode == 'agent' ? 'selected' : '' }}>Agent (Windows)</option>
                            <option value="push" {{ $device->push_mode == 'push' ? 'selected' : '' }}>Push (Webhook)</option>
                            <option value="camera" {{ $device->push_mode == 'camera' ? 'selected' : '' }}>IP Camera (RTMP)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: Camera Duty Modes --}}
        <div id="duty_mode_section" style="{{ $device->push_mode === 'camera' ? '' : 'display: none;' }}">
            <div class="bm-card mb-3">
                <div class="bm-card-head">
                    <h5 class="bm-card-title"><i class="fas fa-tasks"></i> Camera Duty Modes</h5>
                    <small class="text-muted">Enable both for dual-purpose cameras</small>
                </div>
                <div class="bm-card-body">
                    <div class="bm-duty-grid">
                        <div class="bm-duty-tile is-attendance">
                            <div class="custom-control custom-switch custom-switch-on-success mt-1">
                                <input type="hidden" name="is_attendance" value="0">
                                <input type="checkbox" class="custom-control-input" id="is_attendance" name="is_attendance" value="1" {{ $device->is_attendance ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_attendance"></label>
                            </div>
                            <div>
                                <strong><i class="fas fa-user-check mr-1"></i> Attendance Mode</strong>
                                <div class="bm-duty-desc">
                                    Recognized faces &rarr; automatic check-in/out<br>
                                    <span class="badge">45s cooldown per person</span>
                                </div>
                            </div>
                        </div>
                        <div class="bm-duty-tile is-monitoring">
                            <div class="custom-control custom-switch custom-switch-on-warning mt-1">
                                <input type="hidden" name="is_monitoring" value="0">
                                <input type="checkbox" class="custom-control-input" id="is_monitoring" name="is_monitoring" value="1" {{ $device->is_monitoring ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_monitoring"></label>
                            </div>
                            <div>
                                <strong><i class="fas fa-shield-alt mr-1"></i> Monitoring Mode</strong>
                                <div class="bm-duty-desc">
                                    Logs ALL faces with evidence snapshots<br>
                                    <span class="badge">No cooldown</span>
                                    <span class="badge">Unknown faces</span>
                                    <span class="badge">Spoof detection</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 3: Live Camera Health --}}
        @if($device->push_mode === 'camera' && $device->last_heartbeat_at)
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-satellite-dish"></i> Live Camera Health</h5>
                <small class="text-muted">Auto-refreshes every 60s</small>
            </div>
            <div class="bm-card-body">
                <div class="row">
                    <div class="col-lg-3 col-6 mb-2 mb-lg-0">
                        <div class="bm-stat">
                            <i class="fas fa-heartbeat" style="color: var(--tpl-primary);"></i>
                            <div class="bm-stat-label">Heartbeat</div>
                            <div class="bm-stat-value">{{ $device->last_heartbeat_at->diffForHumans(null, true) }}</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6 mb-2 mb-lg-0">
                        <div class="bm-stat">
                            <i class="fas fa-brain" style="color: #7c3aed;"></i>
                            <div class="bm-stat-label">Faces Loaded</div>
                            <div class="bm-stat-value">{{ $device->faces_loaded }}</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="bm-stat">
                            <i class="fas fa-tachometer-alt" style="color: #b45309;"></i>
                            <div class="bm-stat-label">Detection FPS</div>
                            <div class="bm-stat-value">{{ $device->detection_fps ? number_format($device->detection_fps, 1) : '—' }}</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        @php $isOnline = $device->is_online; @endphp
                        <div class="bm-stat">
                            <i class="fas fa-{{ $isOnline ? 'signal' : 'times-circle' }}" style="color: {{ $isOnline ? '#059669' : '#dc2626' }};"></i>
                            <div class="bm-stat-label">Stream</div>
                            <div class="bm-stat-value" style="color: {{ $isOnline ? '#059669' : '#dc2626' }};">{{ $isOnline ? 'Online' : 'Offline' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Section 4: RTMP Stream Config --}}
        @if($device->push_mode == 'camera' && $device->stream_key)
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-video"></i> RTMP Stream Configuration</h5>
            </div>
            <div class="bm-card-body bm-form">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label for="rtmp_url">Server URL</label>
                        <div class="input-group bm-copy-group">
                            <input type="text" id="rtmp_url" class="form-control" value="{{ $device->rtmp_server_url ?: ('rtmp://' . parse_url(config('app.url'), PHP_URL_HOST) . '/live') }}" readonly>
                            <div class="input-group-append">
                                <button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('rtmp_url').value); toastr.success('URL copied!')">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label for="stream_key">Stream Key</label>
                        <div class="input-group bm-copy-group">
                            <input type="text" id="stream_key" class="form-control" value="{{ $device->stream_key }}" readonly>
                            <div class="input-group-append">
                                <button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('stream_key').value); toastr.success('Key copied!')">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bm-form-actions mt-2">
                    <a href="{{ route('school.biometric.devices.monitor', $device->id) }}" target="_blank" class="btn bm-btn-primary btn-sm">
                        <i class="fas fa-tv mr-1"></i> Live Monitor
                    </a>
                    @if($device->is_monitoring)
                    <a href="{{ route('school.biometric.monitoring_logs', ['device_id' => $device->id]) }}" class="btn bm-btn-ghost btn-sm">
                        <i class="fas fa-shield-alt mr-1"></i> Monitoring Logs
                    </a>
                    @endif
                    <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Enter Server URL &amp; Stream Key into your camera's RTMP settings.</small>
                </div>
            </div>
        </div>
        @endif

        {{-- Push Mode: API Token --}}
        @if($device->push_mode == 'push')
        <div class="bm-card mb-3">
            <div class="bm-card-head">
                <h5 class="bm-card-title"><i class="fas fa-key"></i> Device API Token</h5>
            </div>
            <div class="bm-card-body bm-form">
                @if($device->api_token)
                    <div class="input-group bm-copy-group mb-2">
                        <input type="text" id="device_api_token" class="form-control" value="{{ $device->api_token }}" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('device_api_token').value); toastr.success('Token copied!')">
                                <i class="fas fa-copy mr-1"></i> Copy
                            </button>
                        </div>
                    </div>
                    <small class="text-muted d-block mb-2">Use as <code>Authorization: Bearer {token}</code> in device push config.</small>
                @else
                    <p class="text-muted mb-2">No API token generated. Save the device first, then generate.</p>
                @endif
                <a href="{{ route('school.biometric.devices.generate_token', $device->id) }}" class="btn bm-btn-ghost btn-sm" onclick="return confirm('Generate a new API token? This will invalidate any existing token.')">
                    <i class="fas fa-sync-alt mr-1"></i> {{ $device->api_token ? 'Regenerate Token' : 'Generate Token' }}
                </a>
            </div>
        </div>
        @endif

        {{-- Save actions --}}
        <div class="bm-form-actions mb-4">
            <button type="submit" class="btn bm-btn-primary">
                <i class="fas fa-save mr-1"></i> Update Device
            </button>
            <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">Cancel</a>
        </div>
    </form>
@stop

@push('css')
    @include('school.biometric.devices.partials._bm_form_theme')
@endpush

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const pushModeSelect = document.getElementById('push_mode');
        const ipAddressInput = document.getElementById('ip_address');
        const portInput = document.getElementById('port');
        const dutySection = document.getElementById('duty_mode_section');
        const brandRow = document.getElementById('brand_row');
        const ipReq = document.getElementById('ip_req');
        const ipOpt = document.getElementById('ip_opt');
        const portReq = document.getElementById('port_req');

        function setLanRequired(required) {
            // Only LAN/agent devices need an IP + port. Cloud (push) and camera
            // devices reach us over the internet, so those fields are optional.
            if (required) {
                ipAddressInput.setAttribute('required', 'required');
                portInput.setAttribute('required', 'required');
            } else {
                ipAddressInput.removeAttribute('required');
                portInput.removeAttribute('required');
            }
            const op = required ? '1' : '0.5';
            ipAddressInput.closest('.bm-field-col').style.opacity = op;
            portInput.closest('.bm-field-col').style.opacity = op;
            if (ipReq) ipReq.style.display = required ? '' : 'none';
            if (portReq) portReq.style.display = required ? '' : 'none';
            if (ipOpt) ipOpt.style.display = required ? 'none' : '';
        }

        const allowedIpsRow = document.getElementById('allowed_ips_row');

        function toggleFields() {
            const mode = pushModeSelect.value;
            setLanRequired(mode === 'agent');
            if (dutySection) dutySection.style.display = mode === 'camera' ? '' : 'none';
            if (brandRow) brandRow.style.display = mode === 'push' ? 'flex' : 'none';
            if (allowedIpsRow) allowedIpsRow.style.display = mode === 'push' ? 'flex' : 'none';
        }

        if(pushModeSelect) {
            pushModeSelect.addEventListener('change', toggleFields);
            toggleFields();
        }
    });
</script>
@stop
