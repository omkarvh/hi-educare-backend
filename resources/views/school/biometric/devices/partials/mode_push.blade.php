{{-- ═══════════════════════════════════════════════ --}}
{{-- CLOUD PUSH — brand/protocol-accurate setup guide  --}}
{{-- Renders from config/biometric_devices.php so every --}}
{{-- brand shows the protocol it ACTUALLY needs.        --}}
{{-- ═══════════════════════════════════════════════ --}}

@php
    // Comments use // inside @php (never {{-- --}}) to keep the compiled view valid.
    $protocol   = $device->effective_protocol; // 'iclock' | 'json_push'
    $host       = request()->getHost();
    $port       = request()->getPort();
    $scheme     = request()->getScheme();
    $https      = $scheme === 'https' ? 'On' : 'Off';
    $portSuffix = ($port && ! in_array($port, [80, 443])) ? ':' . $port : '';
    $iclockUrl  = $scheme . '://' . $host . $portSuffix . '/iclock/cdata';
    $pushUrl    = url('/api/v1/biometric/push-log');
    $serial     = $device->serial_number ?: 'YOUR_DEVICE_SN';

    // A physical device can NEVER reach 127.0.0.1/localhost (that means "itself").
    // Detect it so we warn instead of printing an address that cannot work.
    $isLoopback = in_array($host, ['127.0.0.1', 'localhost', '0.0.0.0'], true);
    $addressHint = $isLoopback ? 'your-server-LAN-IP-or-domain' : $host;

    $allBrands = config('biometric_devices.brands', []);
    // Only brands that use THIS device's protocol are relevant here.
    $brands = collect($allBrands)->filter(fn ($b) => ($b['protocol'] ?? null) === $protocol);
    // Put the device's own brand first, if set.
    if ($device->brand && $brands->has($device->brand)) {
        $brands = collect([$device->brand => $brands[$device->brand]])->union($brands);
    }

    $sub = fn ($v) => strtr((string) $v, [
        '{host}'   => $addressHint, // shows a safe hint instead of 127.0.0.1 on localhost
        '{port}'   => (string) $port,
        '{https}'  => $https,
        '{push_url}' => $pushUrl,
        '{serial}' => $serial,
    ]);
@endphp

<div class="premium-push-wrapper">

    {{-- Top Status Cards --}}
    <div class="status-cards-row">
        <div class="status-card {{ $device->is_online ? 'online' : 'offline' }}">
            <div class="status-label"><i class="fas fa-wifi"></i> Connection</div>
            <div class="status-badge {{ $device->is_online ? 'online' : 'offline' }}">
                <span class="dot"></span> {{ $device->is_online ? 'Online' : 'Offline' }}
            </div>
        </div>
        <div class="status-card default">
            <div class="status-label"><i class="fas fa-sync-alt"></i> Protocol</div>
            <div class="status-value">{{ $protocol === 'iclock' ? 'ADMS (iclock)' : 'JSON Webhook' }}</div>
        </div>
        <div class="status-card default">
            <div class="status-label"><i class="far fa-clock"></i> Last Seen</div>
            <div class="status-value" style="font-size: 1rem; font-weight: 600; background: #f3f4f6; display: inline-block; padding: 0.2rem 0.6rem; border-radius: 9999px;">
                {{ $device->last_synced_at ? $device->last_synced_at->diffForHumans(null, true) : 'Never' }}
            </div>
        </div>
        <div class="status-card info">
            <div class="status-label"><i class="fas fa-barcode"></i> Serial Number</div>
            <div class="status-value">{{ $device->serial_number ?? '—' }}</div>
        </div>
    </div>

    {{-- Live inbound diagnostics — proof the device is (or isn't) reaching us --}}
    <div class="step-card" style="padding:1.25rem 1.5rem;">
        <div class="step-header" style="margin-bottom:.5rem;">
            <div class="step-number" style="background:#0891b2;"><i class="fas fa-heartbeat"></i></div>
            <h3 class="step-title" style="font-size:1.05rem;">Live Connection Diagnostics</h3>
            <span id="pgHealthBadge" class="ml-auto badge badge-secondary">checking…</span>
        </div>
        <p class="step-description mb-2">The most recent requests we've received from this device. If this stays empty after you configure the device, the device isn't reaching the server (check network/URL/serial).</p>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="thead-light"><tr><th>Time</th><th>From IP</th><th>Transport</th><th>Format</th><th>Detail</th></tr></thead>
                <tbody id="inboundBody">
                    <tr><td colspan="5" class="text-center text-muted py-3">No inbound requests recorded yet.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        const url = "{{ route('school.biometric.devices.diagnostics', $device->id) }}";
        const badge = document.getElementById('pgHealthBadge');
        const body = document.getElementById('inboundBody');
        function esc(s){ const d=document.createElement('div'); d.textContent = s==null?'':s; return d.innerHTML; }
        function poll() {
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(res => {
                    const st = res.status || {};
                    const cls = st.state === 'online' ? 'badge-success' : (st.state === 'degraded' ? 'badge-warning' : 'badge-danger');
                    badge.className = 'ml-auto badge ' + cls;
                    badge.textContent = st.label || 'Unknown';
                    badge.title = st.reason || '';
                    const rows = res.inbound || [];
                    if (!rows.length) {
                        body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No inbound requests recorded yet.</td></tr>';
                        return;
                    }
                    body.innerHTML = rows.map(r =>
                        `<tr>
                            <td>${esc(r.at)}</td>
                            <td>${esc(r.ip)}</td>
                            <td><span class="badge badge-light">${esc(r.transport)}</span></td>
                            <td>${esc(r.format)}</td>
                            <td>${r.ok ? '' : '<i class="fas fa-times text-danger mr-1"></i>'}${esc(r.detail)}</td>
                        </tr>`).join('');
                })
                .catch(() => {});
        }
        poll();
        setInterval(poll, 5000);
    })();
    </script>

    @if($protocol === 'iclock' && ! $device->serial_number)
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            <strong>No serial number set.</strong> ADMS devices authenticate by serial — the device cannot connect until you
            <a href="{{ route('school.biometric.devices.edit', $device->id) }}">add its Serial Number</a>.
        </div>
    @endif

    {{-- Supported Devices Banner (filtered to this protocol) --}}
    <div class="devices-banner">
        <div class="devices-banner-title">
            <i class="fas fa-microchip"></i>
            {{ $protocol === 'iclock' ? 'ADMS Cloud-Server Devices' : 'JSON Webhook Devices' }}
        </div>
        <div class="devices-banner-subtitle">
            @if($protocol === 'iclock')
                Your device speaks the native <strong>ADMS (iclock)</strong> protocol. Enter the server details below in the
                device's Cloud Server menu — no local software, and you can push users back to the device.
            @else
                Your device POSTs <strong>JSON</strong> to a webhook. Configure the push URL and authentication below.
            @endif
        </div>

        <div class="devices-grid">
            @foreach($brands as $key => $b)
                <div class="device-brand {{ $loop->first ? 'active' : '' }}" onclick="selectDevice(this, '{{ $key }}')">
                    @if(!empty($b['tag']))
                        <span class="brand-tag">{{ $b['tag'] }}</span>
                    @endif
                    <div class="brand-icon">{{ $b['icon'] ?? '🔧' }}</div>
                    <div class="brand-name">{{ $b['label'] }}</div>
                </div>
            @endforeach
        </div>

        @foreach($brands as $key => $b)
            <div class="device-config-panel {{ $loop->first ? 'show' : '' }}" id="config-{{ $key }}">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> {{ $b['label'] }} Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Menu Path</div>
                        <div class="config-value">{{ $b['menu_path'] ?? '—' }}</div>
                    </div>
                    @foreach(($b['fields'] ?? []) as $label => $value)
                        <div class="config-item">
                            <div class="config-label">{{ $label }}</div>
                            <div class="config-value">{{ $sub($value) }}</div>
                        </div>
                    @endforeach
                </div>
                @if(!empty($b['notes']))
                    <div class="config-hint mt-2"><i class="fas fa-lightbulb mr-1"></i> {{ $b['notes'] }}</div>
                @endif
            </div>
        @endforeach
    </div>

    @if($protocol === 'iclock')
        {{-- ══════════ ADMS / iclock setup ══════════ --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">1</div>
                <h3 class="step-title">Server Address &amp; Port</h3>
            </div>
            <p class="step-description">In the device's <strong>Cloud Server / ADMS</strong> menu, enter these values. There is no PC or agent software in the middle — the device opens the connection to your server by itself. But it must be able to <em>reach</em> that address over the network.</p>

            @if($isLoopback)
                <div class="alert alert-warning">
                    <strong><i class="fas fa-exclamation-triangle mr-1"></i> You're viewing this on <code>{{ $host }}</code> (localhost).</strong>
                    A physical device <u>cannot</u> reach <code>127.0.0.1</code> — to the device that means “itself”. Enter an address the device can actually reach:
                    <ul class="mb-1 mt-2">
                        <li><strong>Same Wi-Fi / LAN test:</strong> use your computer's LAN IP (run <code>ipconfig</code> → IPv4 Address, e.g. <code>192.168.1.50</code>), and start the server with <code>php artisan serve --host=0.0.0.0 --port={{ $port }}</code> so other devices can connect. Set the device's <strong>HTTPS = OFF</strong> (dev server is plain HTTP).</li>
                        <li><strong>Production:</strong> use your public domain (e.g. <code>school.yourdomain.com</code>), <strong>HTTPS = ON</strong>, port <strong>443</strong>.</li>
                    </ul>
                    Both the device and the server must be on the same network (or the server must be public), and the port must be open in the firewall.
                </div>
            @endif

            <div class="config-grid">
                <div class="config-item">
                    <div class="config-label">Server Address (Domain / IP)</div>
                    <div class="config-value">{{ $addressHint }}</div>
                    @if($isLoopback)<div class="config-hint">Not <code>{{ $host }}</code> — the device can't reach that.</div>@endif
                </div>
                <div class="config-item">
                    <div class="config-label">Server Port</div>
                    <div class="config-value">{{ $port }}</div>
                </div>
                <div class="config-item">
                    <div class="config-label">Enable Domain Name</div>
                    <div class="config-value">Off (using an IP) / On (using a domain)</div>
                </div>
                <div class="config-item">
                    <div class="config-label">HTTPS on device</div>
                    <div class="config-value">{{ $https === 'On' ? 'ON — server is HTTPS' : 'OFF — server is plain HTTP' }}</div>
                    <div class="config-hint">Must match your server, or the device can't connect.</div>
                </div>
            </div>
        </div>

        <div class="step-card">
            <div class="step-header">
                <div class="step-number">2</div>
                <h3 class="step-title">Authentication</h3>
            </div>
            <p class="step-description">ADMS devices identify themselves by <strong>serial number</strong>. We only accept data from a serial registered here — so make sure this device's serial matches the one printed on the hardware.</p>
            <div class="auth-card recommended" style="max-width:520px;">
                <div class="auth-badge">REQUIRED</div>
                <div class="auth-title">Device Serial Number</div>
                <div class="code-block-dark"><span class="key">SN =</span> <span class="string">{{ $serial }}</span></div>
                <div class="auth-hint"><i class="far fa-question-circle mt-1"></i>
                    <span>Set in <a href="{{ route('school.biometric.devices.edit', $device->id) }}" style="color:#93c5fd;">Edit Device</a>. It must exactly match the physical device serial.</span>
                </div>
            </div>
        </div>

        <div class="step-card">
            <div class="step-header">
                <div class="step-number">3</div>
                <h3 class="step-title">Push Users to This Device</h3>
            </div>
            <p class="step-description">ADMS is two-way. Enroll students &amp; staff from the panel and they are applied to the device automatically on its next poll.</p>
            <a href="{{ route('school.biometric.devices.enroll', $device->id) }}" class="btn btn-primary">
                <i class="fas fa-user-plus mr-1"></i> Enroll Users
            </a>
        </div>
    @else
        {{-- ══════════ JSON webhook setup ══════════ --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">1</div>
                <h3 class="step-title">Webhook Endpoint</h3>
            </div>
            <p class="step-description">Configure your device's cloud/push settings to POST attendance to this URL. It accepts both bulk and native manufacturer JSON formats.</p>

            <div class="endpoint-bar">
                <span class="endpoint-method">POST</span>
                <input type="text" id="pushEndpointUrl" class="endpoint-url" value="{{ $pushUrl }}" readonly>
                <button class="endpoint-copy" onclick="copyToClipboard('pushEndpointUrl')">
                    <i class="far fa-copy"></i> Copy URL
                </button>
            </div>
        </div>

        <div class="step-card">
            <div class="step-header">
                <div class="step-number">2</div>
                <h3 class="step-title">Authentication</h3>
            </div>
            <p class="step-description">Your device must authenticate its requests. Use <strong>any one</strong> method it supports.</p>

            <div class="auth-cards-grid">
                <div class="auth-card recommended">
                    <div class="auth-badge">RECOMMENDED</div>
                    <div class="auth-title">Bearer Token</div>
                    <div class="auth-desc">Send the token in the Authorization header</div>
                    <div class="code-block-dark">
                        <span class="key">Authorization:</span> <span class="string">Bearer {{ $device->api_token ? Str::limit($device->api_token, 30, '...') : 'TOKEN_NOT_SET' }}</span>
                    </div>
                    @if(!$device->api_token)
                        <div class="mt-2"><a href="{{ route('school.biometric.devices.edit', $device->id) }}" class="btn btn-sm btn-primary">Generate Token</a></div>
                    @endif
                </div>

                <div class="auth-card">
                    <div class="auth-title">HTTP Basic Auth</div>
                    <div class="auth-desc">Standard Basic Authentication</div>
                    <div class="code-block-dark">
                        <span class="key">Username:</span> <span class="string">{{ $serial }}</span><br>
                        <span class="key">Password:</span> <span class="string">API_TOKEN</span>
                    </div>
                    <div class="auth-hint"><i class="far fa-question-circle mt-1"></i>
                        <span>Server accepts Username=Serial OR Password=Token</span>
                    </div>
                </div>

                <div class="auth-card">
                    <div class="auth-title">Body Payload</div>
                    <div class="auth-desc">Include the serial number in the JSON body</div>
                    <div class="code-block-dark">
                        <span class="punct">{</span> <span class="key">"DeviceSerialNo"</span><span class="punct">:</span> <span class="string">"{{ $serial }}"</span> <span class="punct">}</span>
                    </div>
                    <div class="auth-hint"><span style="color:#6b7280;">Also accepts: <code style="color:#ef4444;background:transparent;padding:0;">DeviceID</code></span></div>
                </div>
            </div>
        </div>

        <div class="step-card">
            <div class="step-header">
                <div class="step-number">3</div>
                <h3 class="step-title">Payload Format</h3>
            </div>
            <p class="step-description">The endpoint auto-detects both the standard bulk format and native manufacturer formats.</p>

            <ul class="nav custom-tabs" id="payloadTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link custom-tab active" id="format-b-tab" data-toggle="tab" href="#format-b" role="tab">Format B: Native Device Push</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link custom-tab" id="format-a-tab" data-toggle="tab" href="#format-a" role="tab">Format A: Bulk <span class="badge ml-2">Recommended</span></a>
                </li>
            </ul>

            <div class="tab-content" id="payloadTabsContent">
                <div class="tab-pane fade show active" id="format-b" role="tabpanel">
                    <div class="payload-grid">
                        <div>
                            <div class="payload-section-title">JSON PAYLOAD</div>
                            <div class="code-block-dark" style="font-size:0.9rem;line-height:1.6;">
<span class="punct">{</span> <span class="key">"DeviceID"</span><span class="punct">:</span> <span class="string">"{{ $serial }}"</span><span class="punct">,</span> <span class="key">"EmployeeID"</span><span class="punct">:</span> <span class="string">"101"</span><span class="punct">,</span> <span class="key">"Date"</span><span class="punct">:</span> <span class="string">"2026-04-01"</span><span class="punct">,</span>
  <span class="key">"Time"</span><span class="punct">:</span> <span class="string">"08:30:00"</span><span class="punct">,</span> <span class="key">"ModeOfPunch"</span><span class="punct">:</span> <span class="string">"finger"</span> <span class="punct">}</span>
                            </div>
                        </div>
                        <div>
                            <div class="payload-section-title">FIELD REFERENCE</div>
                            <div class="field-ref-list">
                                <div class="field-ref-item"><div><div class="field-ref-name">DeviceID</div><div class="field-ref-desc">Device serial (also acts as auth)</div></div><div class="field-ref-type">String</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">EmployeeID</div><div class="field-ref-desc">User ID on device</div></div><div class="field-ref-type">String</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">Date / Time</div><div class="field-ref-desc">Split date and time fields</div></div><div class="field-ref-type">String</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">PunchStatus</div><div class="field-ref-desc">"true"=In, "false"=Out</div></div><div class="field-ref-type">Boolean</div></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="format-a" role="tabpanel">
                    <div class="payload-grid">
                        <div>
                            <div class="payload-section-title">JSON PAYLOAD</div>
                            <div class="code-block-dark" style="font-size:0.9rem;line-height:1.6;white-space:pre-wrap;">
<span class="punct">{</span>
  <span class="key">"logs"</span><span class="punct">:</span> <span class="punct">[</span>
    <span class="punct">{</span>
      <span class="key">"user_id"</span><span class="punct">:</span> <span class="string">"101"</span><span class="punct">,</span>
      <span class="key">"timestamp"</span><span class="punct">:</span> <span class="string">"2026-04-01 08:30:00"</span><span class="punct">,</span>
      <span class="key">"verify_mode"</span><span class="punct">:</span> <span style="color:#f59e0b;">1</span><span class="punct">,</span>
      <span class="key">"status"</span><span class="punct">:</span> <span style="color:#f59e0b;">0</span>
    <span class="punct">}</span>
  <span class="punct">]</span>
<span class="punct">}</span>
                            </div>
                        </div>
                        <div>
                            <div class="payload-section-title">FIELD REFERENCE</div>
                            <div class="field-ref-list">
                                <div class="field-ref-item"><div><div class="field-ref-name">user_id</div><div class="field-ref-desc">Employee/Student ID</div></div><div class="field-ref-type">String</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">timestamp</div><div class="field-ref-desc">YYYY-MM-DD HH:MM:SS</div></div><div class="field-ref-type">String</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">verify_mode</div><div class="field-ref-desc">1=Finger, 4=Face, 15=Card</div></div><div class="field-ref-type">Integer</div></div>
                                <div class="field-ref-item"><div><div class="field-ref-name">status</div><div class="field-ref-desc">0=Check-In, 1=Check-Out</div></div><div class="field-ref-type">Integer</div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-right mt-3">
                <a href="{{ route('school.biometric.playground', ['device' => $device->id]) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-vial mr-1"></i> Test this in the API Playground
                </a>
            </div>
        </div>
    @endif

    {{-- Data Flow (shared, corrected copy) --}}
    <div class="step-card">
        <div class="step-header">
            <div class="step-number">{{ $protocol === 'iclock' ? 4 : 4 }}</div>
            <h3 class="step-title">Data Processing Flow</h3>
        </div>

        <div class="flow-container">
            <div class="flow-node">
                <div class="flow-icon-box yellow"><i class="far fa-hand-pointer"></i></div>
                <div class="flow-label">Device Punch</div>
            </div>
            <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
            <div class="flow-node">
                <div class="flow-icon-box blue"><i class="fas fa-cloud"></i></div>
                <div class="flow-label">{{ $protocol === 'iclock' ? 'ADMS Endpoint' : 'POST Webhook' }}</div>
            </div>
            <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
            <div class="flow-node">
                <div class="flow-icon-box green" style="background:linear-gradient(135deg,#fce7f3,#fbcfe8);color:#ec4899;"><i class="fas fa-file-signature"></i></div>
                <div class="flow-label">Biometric Log</div>
            </div>
            <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
            <div class="flow-node">
                <div class="flow-icon-box purple" style="background:linear-gradient(135deg,#dcfce7,#bbf7d0);color:#22c55e;"><i class="far fa-check-square"></i></div>
                <div class="flow-label">Auto Attendance</div>
            </div>
        </div>

        <div class="flow-details-grid">
            <div class="flow-detail-item">
                <div class="flow-detail-icon blue"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <div class="flow-detail-title">Smart Deduplication</div>
                    <div class="flow-detail-desc">The same punch re-sent is ignored, and rapid double-taps within 10 seconds are collapsed — but a genuine check-out after a check-in is always kept.</div>
                </div>
            </div>
            <div class="flow-detail-item">
                <div class="flow-detail-icon purple"><i class="fas fa-cog"></i></div>
                <div>
                    <div class="flow-detail-title">Background Processing</div>
                    <div class="flow-detail-desc">A queued job maps each device user to a student/staff record and writes attendance — the device is never kept waiting.</div>
                </div>
            </div>
            <div class="flow-detail-item">
                <div class="flow-detail-icon green"><i class="fas fa-wifi"></i></div>
                <div>
                    <div class="flow-detail-title">Online Status</div>
                    <div class="flow-detail-desc">Shows online while the device has checked in recently (within 15 minutes for cloud-push devices).</div>
                </div>
            </div>
        </div>
    </div>

</div>
