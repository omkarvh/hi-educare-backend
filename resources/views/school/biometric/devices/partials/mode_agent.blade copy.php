    {{-- ═══════════════════════════════════════════════ --}}
    {{-- AGENT MODE — Full Device Control                --}}
    {{-- ═══════════════════════════════════════════════ --}}
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-gamepad mr-1"></i> Control Actions</h3>
            <div class="card-tools">
                <span class="badge badge-primary mr-2 p-2"><i class="fas fa-desktop mr-1"></i> Agent Sync</span>
                <span class="badge {{ $device->is_online ? 'badge-success' : 'badge-danger' }} p-2">
                    {{ $device->is_online ? 'ONLINE' : 'OFFLINE' }}
                </span>
            </div>
        </div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="force_sync">
                        <button type="submit" class="btn btn-app bg-info w-100">
                            <i class="fas fa-sync"></i> Sync Now
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="reboot">
                        <button type="submit" class="btn btn-app bg-danger w-100" onclick="return confirm('Restart device?');">
                            <i class="fas fa-power-off"></i> Restart Device
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="shutdown">
                        <button type="submit" class="btn btn-app bg-dark w-100" onclick="return confirm('Shutdown device? It will not turn on automatically.');">
                            <i class="fas fa-plug"></i> Shutdown
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="voice_test">
                        <button type="submit" class="btn btn-app bg-warning w-100">
                            <i class="fas fa-volume-up"></i> Voice Test
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="clear_logs">
                        <button type="submit" class="btn btn-app bg-secondary w-100" onclick="return confirm('Start fresh? This deletes logs on device.');">
                            <i class="fas fa-trash-alt"></i> Clear Logs
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="clear_admins">
                        <button type="submit" class="btn btn-app bg-maroon w-100" onclick="return confirm('Clear all Admin privileges from device?');">
                            <i class="fas fa-user-shield"></i> Clear Admins
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="sync_time">
                        <button type="submit" class="btn btn-app bg-primary w-100">
                            <i class="fas fa-clock"></i> Sync Time
                        </button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <button type="button" class="btn btn-app bg-gray w-100" data-toggle="modal" data-target="#deviceInfoModal">
                        <i class="fas fa-info-circle"></i> Device Info
                    </button>
                </div>

                <!-- Device Info Modal -->
                <div class="modal fade" id="deviceInfoModal" tabindex="-1" role="dialog">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Device Information</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
                            <div class="modal-body text-left">
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Device Name</dt><dd class="col-sm-8">{{ $device->name }}</dd>
                                    <dt class="col-sm-4">IP Address</dt><dd class="col-sm-8">{{ $device->ip_address }}</dd>
                                    <dt class="col-sm-4">Port</dt><dd class="col-sm-8">{{ $device->port }}</dd>
                                    <dt class="col-sm-4">Serial Number</dt><dd class="col-sm-8">{{ $device->serial_number ?? 'N/A' }}</dd>
                                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><span class="badge {{ $device->is_online ? 'badge-success' : 'badge-danger' }}">{{ $device->is_online ? 'Online' : 'Offline' }}</span></dd>
                                </dl>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
                        </div>
                    </div>
                </div>

                {{-- Critical Data Management --}}
                <div class="col-12 mt-2"><hr>
                   <h5 class="text-danger"><i class="fas fa-exclamation-triangle"></i> Critical Data Management & Recovery</h5>
                   <div class="alert alert-danger p-2" style="font-size:0.9rem">
                       <i class="fas fa-exclamation-circle"></i> <b>CRITICAL WARNING:</b> These actions modify core device data. <b>"Restore"</b> operations will OVERWRITE existing templates.
                   </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                        @csrf <input type="hidden" name="command" value="fetch_templates_from_device">
                        <button type="submit" class="btn btn-block bg-purple" onclick="return confirm('Backup all fingerprints FROM this device TO Cloud?');"><i class="fas fa-cloud-upload-alt mr-1"></i> Backup to Cloud</button>
                    </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                     <form action="{{ route('school.biometric.devices.command', $device->id) }}" method="POST">
                         @csrf <input type="hidden" name="command" value="push_templates_to_device">
                         <button type="submit" class="btn btn-block bg-pink" onclick="return confirm('CRITICAL: Restore fingerprints FROM Cloud TO this device?');"><i class="fas fa-cloud-download-alt mr-1"></i> Restore from Cloud</button>
                     </form>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <a href="{{ route('school.biometric.devices.templates.export', $device->id) }}" class="btn btn-block bg-teal" target="_blank"><i class="fas fa-file-download mr-1"></i> Export JSON</a>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <form action="{{ route('school.biometric.devices.templates.import', $device->id) }}" method="POST" enctype="multipart/form-data" id="importForm">
                        @csrf
                        <input type="file" name="json_file" id="jsonFileInput" style="display: none;" onchange="if(confirm('Import templates?')) document.getElementById('importForm').submit();">
                        <button type="button" class="btn btn-block bg-orange" onclick="document.getElementById('jsonFileInput').click();"><i class="fas fa-file-upload mr-1"></i> Import JSON</button>
                    </form>
                </div>
            </div>
            
            <hr>
            <h5 class="mb-3"><i class="fas fa-users mr-1"></i> User & Data Management</h5>
            <div class="row text-center">
                <div class="col-md-3 col-sm-6 mb-3">
                    <a href="{{ route('school.biometric.devices.mapping', $device->id) }}" class="btn btn-app bg-indigo w-100"><i class="fas fa-users-cog"></i> User Mapping</a>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <a href="{{ route('school.biometric.devices.logs', $device->id) }}" class="btn btn-app bg-navy w-100"><i class="fas fa-table"></i> Device Logs</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Response Log -->
    <div class="card card-dark">
        <div class="card-header d-flex justify-content-between">
            <h3 class="card-title">Response Log</h3>
            <div class="card-tools"><button class="btn btn-xs btn-default" id="refreshLogBtn"><i class="fas fa-sync"></i> Refresh</button></div>
        </div>
        <div class="card-body bg-black p-2" id="logContainer" style="height: 250px; overflow-y: auto; font-family: monospace;">
            @include('school.biometric.devices.partials.log_content')
        </div>
    </div>
