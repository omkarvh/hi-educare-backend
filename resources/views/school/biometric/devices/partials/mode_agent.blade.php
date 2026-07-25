<div class="premium-push-wrapper">
    {{-- Top Status Cards --}}
    <div class="status-cards-row">
        <div class="status-card {{ $device->is_online ? 'online' : 'offline' }}">
            <div class="status-label"><i class="fas fa-wifi"></i> Connection</div>
            <div class="status-badge {{ $device->is_online ? 'online' : 'offline' }}">
                <span class="dot"></span> {{ $device->is_online ? 'Online' : 'Offline' }}
            </div>
        </div>
        <div class="status-card info">
            <div class="status-label"><i class="fas fa-server"></i> IP & Port</div>
            <div class="status-value">{{ $device->ip_address }}:{{ $device->port }}</div>
        </div>
        <div class="status-card info">
            <div class="status-label"><i class="fas fa-barcode"></i> Serial Number</div>
            <div class="status-value">{{ $device->serial_number ?? '—' }}</div>
        </div>
        <div class="status-card default" style="cursor:pointer;" data-toggle="modal" data-target="#deviceInfoModal">
            <div class="status-label"><i class="fas fa-info-circle"></i> Details</div>
            <div class="status-value" style="color: #2563eb; font-weight: 600;">View Info &rarr;</div>
        </div>
    </div>

    {{-- Virtual Device Control Panel --}}
    <div class="virtual-device-container">
        <div class="virtual-device">
            <div class="device-screen">
                <div class="device-grid">
                    <!-- Sync -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="force_sync">
                        <button type="submit" class="device-app">
                            <i class="fas fa-sync device-app-icon" style="color: #3b82f6;"></i>
                            <span class="device-app-label">Force Sync</span>
                        </button>
                    </form>
                    
                    <!-- Time -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="sync_time">
                        <button type="submit" class="device-app">
                            <i class="fas fa-clock device-app-icon" style="color: #10b981;"></i>
                            <span class="device-app-label">Sync Time</span>
                        </button>
                    </form>

                    <!-- Voice -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="voice_test">
                        <button type="submit" class="device-app">
                            <i class="fas fa-volume-up device-app-icon" style="color: #f59e0b;"></i>
                            <span class="device-app-label">Voice Test</span>
                        </button>
                    </form>

                    <!-- Reboot -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="reboot">
                        <button type="submit" class="device-app" onclick="return confirm('Restart device?');">
                            <i class="fas fa-power-off device-app-icon" style="color: #ef4444;"></i>
                            <span class="device-app-label">Reboot</span>
                        </button>
                    </form>

                    <!-- Shutdown -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="shutdown">
                        <button type="submit" class="device-app" onclick="return confirm('Shutdown device?');">
                            <i class="fas fa-plug device-app-icon" style="color: #9ca3af;"></i>
                            <span class="device-app-label">Power Off</span>
                        </button>
                    </form>

                    <!-- Wipe Logs -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="clear_logs">
                        <button type="submit" class="device-app" onclick="return confirm('Wipe all logs?');">
                            <i class="fas fa-trash-alt device-app-icon" style="color: #fca5a5;"></i>
                            <span class="device-app-label">Clear Logs</span>
                        </button>
                    </form>

                    <!-- Wipe Admins -->
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST" class="device-app-form">
                        @csrf <input type="hidden" name="command" value="clear_admins">
                        <button type="submit" class="device-app" onclick="return confirm('Wipe admins?');">
                            <i class="fas fa-user-shield device-app-icon" style="color: #f87171;"></i>
                            <span class="device-app-label">Clr Admins</span>
                        </button>
                    </form>

                    <!-- Device Info -->
                    <div class="device-app-form">
                        <button type="button" class="device-app" data-toggle="modal" data-target="#deviceInfoModal">
                            <i class="fas fa-info-circle device-app-icon" style="color: #60a5fa;"></i>
                            <span class="device-app-label">Sys Info</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="device-keypad">
                <button type="button" class="device-key">ESC</button>
                <button type="button" class="device-key">M/OK</button>
                <button type="button" class="device-key">&uarr;</button>
                <button type="button" class="device-key">&darr;</button>
            </div>
        </div>
    </div>

    {{-- Step 2: Biometric Data --}}
    <div class="step-card">
        <div class="step-header">
            <div class="step-number" style="background: #f3e8ff; color: #a855f7;"><i class="fas fa-fingerprint"></i></div>
            <h3 class="step-title">Biometric Data Management</h3>
        </div>
        <p class="step-description">Backup or restore fingerprint templates and user data to/from the cloud.</p>
        
        <div class="flow-container" style="margin-bottom: 2rem;">
            <div class="flow-node">
                <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                    @csrf <input type="hidden" name="command" value="fetch_templates_from_device">
                    <button type="submit" class="btn btn-link p-0 border-0" onclick="return confirm('Backup all fingerprints FROM this device TO Cloud?');" style="text-decoration:none;">
                        <div class="flow-icon-box purple"><i class="fas fa-cloud-upload-alt"></i></div>
                        <div class="flow-label text-dark mt-3 font-weight-bold" style="font-size:0.95rem;">Backup to Cloud</div>
                    </button>
                </form>
            </div>
            
            <div class="flow-node">
                 <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                     @csrf <input type="hidden" name="command" value="push_templates_to_device">
                     <button type="submit" class="btn btn-link p-0 border-0" onclick="return confirm('CRITICAL: Restore fingerprints FROM Cloud TO this device? OVERWRITES existing.');" style="text-decoration:none;">
                         <div class="flow-icon-box blue"><i class="fas fa-cloud-download-alt"></i></div>
                         <div class="flow-label text-dark mt-3 font-weight-bold" style="font-size:0.95rem;">Restore to Device</div>
                     </button>
                 </form>
            </div>

            <div class="flow-node">
                <a href="{{ route('school.biometric.devices.templates.export', $device->id) }}" target="_blank" class="btn btn-link p-0 border-0" style="text-decoration:none;">
                    <div class="flow-icon-box green" style="background: linear-gradient(135deg, #dcfce7, #bbf7d0); color: #22c55e;"><i class="fas fa-download"></i></div>
                    <div class="flow-label text-dark mt-3 font-weight-bold" style="font-size:0.95rem;">Export JSON</div>
                </a>
            </div>

            <div class="flow-node">
                <form action="{{ route('school.biometric.devices.templates.import', $device->id) }}" method="POST" enctype="multipart/form-data" id="importForm">
                    @csrf
                    <input type="file" name="json_file" id="jsonFileInput" style="display: none;" onchange="if(confirm('Import templates?')) document.getElementById('importForm').submit();">
                    <button type="button" class="btn btn-link p-0 border-0" onclick="document.getElementById('jsonFileInput').click();" style="text-decoration:none;">
                        <div class="flow-icon-box yellow"><i class="fas fa-upload"></i></div>
                        <div class="flow-label text-dark mt-3 font-weight-bold" style="font-size:0.95rem;">Import JSON</div>
                    </button>
                </form>
            </div>
        </div>
    </div>



    {{-- System Navigation Links --}}
    <div class="row mb-4">
        <div class="col-md-6">
            <a href="{{ route('school.biometric.devices.mapping', $device->id) }}" class="nav-action-btn mapping">
                <i class="fas fa-users-cog mr-2"></i> User Mapping Database
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('school.biometric.devices.logs', $device->id) }}" class="nav-action-btn logs">
                <i class="fas fa-table mr-2"></i> System Audit Logs
            </a>
        </div>
    </div>

    <!-- Response Log -->
    <div class="step-card shadow-sm" style="padding: 0; overflow: hidden; border-radius: 12px;">
        <div class="d-flex justify-content-between align-items-center" style="background: #111827; padding: 1rem 1.5rem; border-bottom: 1px solid #374151;">
            <div style="color: #9ca3af; font-family: monospace;"><i class="fas fa-terminal mr-2 text-success"></i> root@{{ $device->ip_address ?? 'device' }}:/var/log/sync</div>
            <button class="btn btn-xs btn-outline-secondary text-white" id="refreshLogBtn" style="border-color: #4b5563;"><i class="fas fa-sync"></i> Refresh</button>
        </div>
        <div style="background: #000; padding: 1rem; height: 250px; overflow-y: auto; font-family: monospace; font-size: 0.875rem; color: #4ade80; line-height: 1.6;" id="logContainer">
            @include('school.biometric.devices.partials.log_content')
        </div>
    </div>

</div>

<!-- Device Info Modal -->
<div class="modal fade" id="deviceInfoModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);">
            <div class="modal-header bg-light" style="border-radius: 16px 16px 0 0; padding: 1.5rem;">
                <h5 class="modal-title font-weight-bold text-primary"><i class="fas fa-microchip mr-2"></i> System Hardware Info</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-4">
                <table class="table table-borderless mb-0">
                    <tr><td class="text-muted" style="width: 40%;">Device Name</td><td class="font-weight-bold text-dark">{{ $device->name }}</td></tr>
                    <tr><td class="text-muted">IP Address</td><td class="font-weight-bold text-dark">{{ $device->ip_address }}</td></tr>
                    <tr><td class="text-muted">Port</td><td class="font-weight-bold text-dark">{{ $device->port }}</td></tr>
                    <tr><td class="text-muted">Serial Number</td><td class="font-weight-bold text-dark">{{ $device->serial_number ?? 'N/A' }}</td></tr>
                    <tr><td class="text-muted">Status</td><td><span class="badge {{ $device->is_online ? 'badge-success' : 'badge-danger' }}">{{ $device->is_online ? 'Online' : 'Offline' }}</span></td></tr>
                </table>
            </div>
            <div class="modal-footer bg-light" style="border-radius: 0 0 16px 16px; padding: 1rem 1.5rem;">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
