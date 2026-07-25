    {{-- ═══════════════════════════════════════════════ --}}
    {{-- PUSH MODE — Premium Custom UI                   --}}
    {{-- ═══════════════════════════════════════════════ --}}
    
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
                <div class="status-label"><i class="fas fa-sync-alt"></i> Sync Mode</div>
                <div class="status-value">{{ ucfirst($device->push_mode) }}</div>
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

        {{-- Supported Devices Banner --}}
        <div class="devices-banner">
            <div class="devices-banner-title">
                <i class="fas fa-microchip"></i> Supported Biometric Devices
            </div>
            <div class="devices-banner-subtitle">
                Select your device brand below to view specific configuration instructions. Our platform supports all major biometric manufacturers with native push protocols.
            </div>
            
            <div class="devices-grid">
                <div class="device-brand active" onclick="selectDevice(this, 'zkteco')">
                    <span class="brand-tag" style="background:#10b981;">Popular</span>
                    <div class="brand-icon">👁️</div>
                    <div class="brand-name">ZKTeco</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'timewatch')">
                    <div class="brand-icon">⌚</div>
                    <div class="brand-name">TimeWatch</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'eSSL')">
                    <span class="brand-tag" style="background:#10b981;">Native</span>
                    <div class="brand-icon">🔐</div>
                    <div class="brand-name">eSSL</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'hikvision')">
                    <div class="brand-icon">📹</div>
                    <div class="brand-name">Hikvision</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'realtime')">
                    <div class="brand-icon">⚡</div>
                    <div class="brand-name">Realtime</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'mantra')">
                    <div class="brand-icon">🖐️</div>
                    <div class="brand-name">Mantra</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'secugen')">
                    <div class="brand-icon">🔒</div>
                    <div class="brand-name">SecuGen</div>
                </div>
                <div class="device-brand" onclick="selectDevice(this, 'other')">
                    <div class="brand-icon">🔧</div>
                    <div class="brand-name">Other/Generic</div>
                </div>
            </div>

            <!-- Device Specific Config Panel -->
            <div class="device-config-panel show" id="config-zkteco">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> ZKTeco Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Settings &rarr; Communication &rarr; Cloud Server</div>
                        <div class="config-hint">Navigate to cloud settings in your ZKTeco device menu</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Server URL</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                        <div class="config-hint">Replace YOUR_IP with your server IP or domain</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Request Method</div>
                        <div class="config-value">POST (JSON Format)</div>
                        <div class="config-hint">Select "JSON" as the data format in device settings</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Authentication</div>
                        <div class="config-value">Bearer Token or Basic Auth</div>
                        <div class="config-hint">Copy the token from the Authentication section below</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-timewatch">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> TimeWatch Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Menu &rarr; Network &rarr; Push Settings</div>
                        <div class="config-hint">Access push configuration from the main menu</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Push URL</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                        <div class="config-hint">Enter the webhook endpoint in Push URL field</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Content Type</div>
                        <div class="config-value">application/json</div>
                        <div class="config-hint">Set header content type to JSON</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Serial Key Field</div>
                        <div class="config-value">DeviceSerialNo or DeviceID</div>
                        <div class="config-hint">Use "{{ $device->serial_number ?? 'PD' }}" as device identifier in payload</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-eSSL">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> eSSL Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Device Mgmt &rarr; Server Settings &rarr; Push Data</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Server IP/Domain</div>
                        <div class="config-value">{{ request()->getHost() }}:{{ request()->getPort() }}</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">API Path</div>
                        <div class="config-value">/api/v1/biometric/push-log</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Protocol</div>
                        <div class="config-value">HTTP POST (Native Format B)</div>
                        <div class="config-hint">eSSL devices work best with Native Device Push format</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-hikvision">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> Hikvision Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Network &rarr; Advanced &rarr; ISAPI</div>
                        <div class="config-hint">Enable ISAPI protocol for listening/pushing</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Listening Server</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Event Type</div>
                        <div class="config-value">Access Control Event</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Authentication</div>
                        <div class="config-value">Digest / Basic</div>
                        <div class="config-hint">Map device serial number as username</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-realtime">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> Realtime Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Comm &rarr; Web Server</div>
                        <div class="config-hint">Configure web server push parameters</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Server URL</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-mantra">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> Mantra Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Settings &rarr; Push Server</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">URL Endpoint</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-secugen">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> SecuGen Configuration Guide
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Device Path</div>
                        <div class="config-value">Network &rarr; HTTP Push</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">URL Endpoint</div>
                        <div class="config-value">{{ url('/api/v1/biometric/push-log') }}</div>
                    </div>
                </div>
            </div>

            <div class="device-config-panel" id="config-other">
                <div class="config-panel-title">
                    <i class="fas fa-info-circle"></i> Generic Device Configuration
                </div>
                <div class="config-grid">
                    <div class="config-item">
                        <div class="config-label">Protocol</div>
                        <div class="config-value">HTTP/HTTPS POST</div>
                        <div class="config-hint">Any device supporting HTTP POST can integrate</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Payload</div>
                        <div class="config-value">JSON (Format A or B)</div>
                        <div class="config-hint">Use Bulk format for multiple devices, Native for single</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Auth Method</div>
                        <div class="config-value">Bearer / Basic / Body Token</div>
                        <div class="config-hint">Choose based on your device capabilities</div>
                    </div>
                    <div class="config-item">
                        <div class="config-label">Need Help?</div>
                        <div class="config-value">Contact Support</div>
                        <div class="config-hint">Send us your device model for specific instructions</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 1: Webhook Endpoint --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">1</div>
                <h3 class="step-title">Webhook Endpoint</h3>
            </div>
            <p class="step-description">Configure your device's cloud server settings to POST attendance punches to the following URL. This endpoint accepts both bulk and native device formats.</p>
            
            <div class="endpoint-bar">
                <span class="endpoint-method">POST</span>
                <input type="text" id="pushEndpointUrl" class="endpoint-url" value="{{ url('/api/v1/biometric/push-log') }}" readonly>
                <button class="endpoint-copy" onclick="copyToClipboard('pushEndpointUrl')">
                    <i class="far fa-copy"></i> Copy URL
                </button>
            </div>
        </div>

        {{-- Step 2: Authentication --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">2</div>
                <h3 class="step-title">Authentication</h3>
            </div>
            <p class="step-description">Your device must authenticate its requests. Use <strong>any one</strong> of the following methods supported by your device.</p>
            
            <div class="auth-cards-grid">
                {{-- Auth Card 1 --}}
                <div class="auth-card recommended">
                    <div class="auth-badge">RECOMMENDED</div>
                    <div class="auth-title">Bearer Token</div>
                    <div class="auth-desc">Send token in the Authorization header</div>
                    <div class="code-block-dark">
                        <span class="key">Authorization:</span> <span class="string">Bearer {{ $device->api_token ? Str::limit($device->api_token, 30, '...') : 'TOKEN_NOT_SET' }}</span>
                    </div>
                    @if(!$device->api_token)
                        <div class="mt-2"><a href="{{ route('school.biometric.devices.edit', $device->id) }}" class="btn btn-sm btn-primary">Generate Token</a></div>
                    @endif
                </div>

                {{-- Auth Card 2 --}}
                <div class="auth-card">
                    <div class="auth-title">HTTP Basic Auth</div>
                    <div class="auth-desc">Configure standard Basic Authentication</div>
                    <div class="code-block-dark">
                        <span class="key">Username:</span> <span class="string">{{ $device->serial_number ?? 'SERIAL_NO' }}</span><br>
                        <span class="key">Password:</span> <span class="string">API_TOKEN</span>
                    </div>
                    <div class="auth-hint">
                        <i class="far fa-question-circle mt-1"></i>
                        <span>Server validates Username=Serial OR Password=Token</span>
                    </div>
                </div>

                {{-- Auth Card 3 --}}
                <div class="auth-card">
                    <div class="auth-title">Body Payload</div>
                    <div class="auth-desc">Include serial number inside the JSON body</div>
                    <div class="code-block-dark">
                        <span class="punct">{</span> <span class="key">"DeviceSerialNo"</span><span class="punct">:</span> <span class="string">"{{ $device->serial_number ?? 'SN' }}"</span> <span class="punct">}</span>
                    </div>
                    <div class="auth-hint">
                        <span style="color: #6b7280;">Also accepts keys: <code style="color: #ef4444; background: transparent; padding:0;">DeviceID</code>, <code style="color: #ef4444; background: transparent; padding:0;">deviceID</code></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 3: Payload Format --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">3</div>
                <h3 class="step-title">Payload Format</h3>
            </div>
            <p class="step-description">The endpoint automatically detects and accepts both standard bulk formats and native manufacturer formats.</p>
            
            <ul class="nav custom-tabs" id="payloadTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link custom-tab active" id="format-b-tab" data-toggle="tab" href="#format-b" role="tab">
                        Format B: Native Device Push
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link custom-tab" id="format-a-tab" data-toggle="tab" href="#format-a" role="tab">
                        Format A: Bulk <span class="badge ml-2">Recommended</span>
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="payloadTabsContent">
                {{-- Format B Tab (Active by default to match screenshot) --}}
                <div class="tab-pane fade show active" id="format-b" role="tabpanel">
                    <div class="payload-grid">
                        <div>
                            <div class="payload-section-title">JSON PAYLOAD</div>
                            <div class="code-block-dark" style="font-size: 0.9rem; line-height: 1.6;">
<span class="punct">{</span> <span class="key">"DeviceID"</span><span class="punct">:</span> <span class="string">"{{ $device->serial_number ?? 'PD' }}"</span><span class="punct">,</span> <span class="key">"EmployeeID"</span><span class="punct">:</span> <span class="string">"101"</span><span class="punct">,</span> <span class="key">"Date"</span><span class="punct">:</span> <span class="string">"2026-04-01"</span><span class="punct">,</span>
  <span class="key">"Time"</span><span class="punct">:</span> <span class="string">"08:30:00"</span><span class="punct">,</span> <span class="key">"ModeOfPunch"</span><span class="punct">:</span> <span class="string">"finger"</span> <span class="punct">}</span>
                            </div>
                        </div>
                        <div>
                            <div class="payload-section-title">FIELD REFERENCE</div>
                            <div class="field-ref-list">
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">DeviceID</div>
                                        <div class="field-ref-desc">Device serial (also acts as auth)</div>
                                    </div>
                                    <div class="field-ref-type">String</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">EmployeeID</div>
                                        <div class="field-ref-desc">User ID on device</div>
                                    </div>
                                    <div class="field-ref-type">String</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">Date / Time</div>
                                        <div class="field-ref-desc">Split date and time fields</div>
                                    </div>
                                    <div class="field-ref-type">String</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">PunchStatus</div>
                                        <div class="field-ref-desc">"true"=In, "false"=Out</div>
                                    </div>
                                    <div class="field-ref-type">Boolean</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Format A Tab --}}
                <div class="tab-pane fade" id="format-a" role="tabpanel">
                    <div class="payload-grid">
                        <div>
                            <div class="payload-section-title">JSON PAYLOAD</div>
                            <div class="code-block-dark" style="font-size: 0.9rem; line-height: 1.6; white-space: pre-wrap;">
<span class="punct">{</span>
  <span class="key">"logs"</span><span class="punct">:</span> <span class="punct">[</span>
    <span class="punct">{</span>
      <span class="key">"user_id"</span><span class="punct">:</span> <span class="string">"101"</span><span class="punct">,</span>
      <span class="key">"timestamp"</span><span class="punct">:</span> <span class="string">"2026-04-01 08:30:00"</span><span class="punct">,</span>
      <span class="key">"verify_mode"</span><span class="punct">:</span> <span style="color: #f59e0b;">1</span><span class="punct">,</span>
      <span class="key">"status"</span><span class="punct">:</span> <span style="color: #f59e0b;">0</span>
    <span class="punct">}</span>
  <span class="punct">]</span>
<span class="punct">}</span>
                            </div>
                        </div>
                        <div>
                            <div class="payload-section-title">FIELD REFERENCE</div>
                            <div class="field-ref-list">
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">user_id</div>
                                        <div class="field-ref-desc">Employee/Student ID</div>
                                    </div>
                                    <div class="field-ref-type">String</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">timestamp</div>
                                        <div class="field-ref-desc">Punch datetime (YYYY-MM-DD HH:MM:SS)</div>
                                    </div>
                                    <div class="field-ref-type">String</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">verify_mode</div>
                                        <div class="field-ref-desc">1=Finger, 4=Face, 15=Card</div>
                                    </div>
                                    <div class="field-ref-type">Integer</div>
                                </div>
                                <div class="field-ref-item">
                                    <div>
                                        <div class="field-ref-name">status</div>
                                        <div class="field-ref-desc">0=Check-In, 1=Check-Out</div>
                                    </div>
                                    <div class="field-ref-type">Integer</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 4: Data Flow --}}
        <div class="step-card">
            <div class="step-header">
                <div class="step-number">4</div>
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
                    <div class="flow-label">POST Webhook</div>
                </div>
                <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                
                <div class="flow-node">
                    <div class="flow-icon-box green" style="background: linear-gradient(135deg, #fce7f3, #fbcfe8); color: #ec4899;"><i class="fas fa-file-signature"></i></div>
                    <div class="flow-label">Biometric Log</div>
                </div>
                <div class="flow-arrow"><i class="fas fa-arrow-right"></i></div>
                
                <div class="flow-node">
                    <div class="flow-icon-box purple" style="background: linear-gradient(135deg, #dcfce7, #bbf7d0); color: #22c55e;"><i class="far fa-check-square"></i></div>
                    <div class="flow-label">Auto Attendance</div>
                </div>
            </div>

            <div class="flow-details-grid">
                <div class="flow-detail-item">
                    <div class="flow-detail-icon blue"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <div class="flow-detail-title">Deduplication</div>
                        <div class="flow-detail-desc">5-minute cache lock prevents duplicate punches from being recorded in the system.</div>
                    </div>
                </div>
                <div class="flow-detail-item">
                    <div class="flow-detail-icon purple"><i class="fas fa-cog"></i></div>
                    <div>
                        <div class="flow-detail-title">Background Processing</div>
                        <div class="flow-detail-desc">Background jobs map device users to system records asynchronously for optimal performance.</div>
                    </div>
                </div>
                <div class="flow-detail-item">
                    <div class="flow-detail-icon green"><i class="fas fa-wifi"></i></div>
                    <div>
                        <div class="flow-detail-title">Online Status</div>
                        <div class="flow-detail-desc">Device shows as online if a push occurred in the last 5 minutes.</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
