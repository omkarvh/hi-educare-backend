@extends('adminlte::page')

@section('title', 'Add Biometric Device')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between bm-page-head">
    <div>
        <h3 class="mb-0">Add New Device</h3>
        <small class="text-muted">Select an integration mode and configure your device</small>
    </div>
    <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Devices
    </a>
</div>
@stop

@section('content')
    <form action="{{ route('school.biometric.devices.store') }}" method="POST" id="deviceForm">
        @csrf

        {{-- Step 1: Mode Selection --}}
        <div class="bm-step"><span class="bm-step-num">1</span> Choose Integration Mode</div>

        <input type="hidden" name="push_mode" id="push_mode" value="{{ old('push_mode', 'agent') }}">

        <div class="bm-mode-select">
            <div class="bm-mode-option active" data-mode="agent">
                <div class="bm-mode-check"><i class="fas fa-check-circle"></i></div>
                <div class="bm-mode-icon is-agent"><i class="fas fa-desktop"></i></div>
                <div class="bm-mode-title">Local Agent Sync</div>
                <div class="bm-mode-desc">For legacy devices on your local network. Requires the Windows Sync Agent running on a local PC.</div>
            </div>

            <div class="bm-mode-option" data-mode="push">
                <div class="bm-mode-check"><i class="fas fa-check-circle"></i></div>
                <div class="bm-mode-icon is-push"><i class="fas fa-cloud-upload-alt"></i></div>
                <div class="bm-mode-title">Cloud Push ADMS</div>
                <div class="bm-mode-desc">For modern Wi-Fi devices. Connects directly to our cloud via HTTP Webhook. Zero local software required.</div>
            </div>

            <div class="bm-mode-option" data-mode="camera">
                <div class="bm-mode-check"><i class="fas fa-check-circle"></i></div>
                <div class="bm-mode-icon is-camera"><i class="fas fa-video"></i></div>
                <div class="bm-mode-title">AI IP Camera</div>
                <div class="bm-mode-desc">For AI face-recognition cameras. Pushes an RTMP video stream directly to the platform for instant AI logging.</div>
            </div>
        </div>

        {{-- Step 2: Configuration --}}
        <div class="bm-step"><span class="bm-step-num">2</span> Device Configuration</div>

        <div class="bm-card mb-4">
            <div class="bm-card-body bm-form">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Device Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Main Gate Entrance" required value="{{ old('name') }}">
                        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="serial_number">Serial Number</label>
                        <input type="text" name="serial_number" id="serial_number" class="form-control @error('serial_number') is-invalid @enderror" placeholder="e.g. ABCD123456789" value="{{ old('serial_number') }}">
                        @error('serial_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="row" id="network_fields">
                    <div class="col-md-6 mb-3">
                        <label for="ip_address">IP Address <span class="text-danger">*</span></label>
                        <input type="text" name="ip_address" id="ip_address" class="form-control @error('ip_address') is-invalid @enderror" placeholder="192.168.1.201" required value="{{ old('ip_address') }}">
                        @error('ip_address') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="port">Port <span class="text-danger">*</span></label>
                        <input type="number" name="port" id="port" class="form-control @error('port') is-invalid @enderror" value="{{ old('port', '4370') }}" required>
                        @error('port') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="direction">Attendance Direction</label>
                        <select name="direction" id="direction" class="custom-select">
                            <option value="auto" {{ old('direction') == 'auto' ? 'selected' : '' }}>Auto (Depends on device status key)</option>
                            <option value="in" {{ old('direction') == 'in' ? 'selected' : '' }}>Check-IN Only</option>
                            <option value="out" {{ old('direction') == 'out' ? 'selected' : '' }}>Check-OUT Only</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="custom-select">
                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active (Processing Logs)</option>
                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive (Disabled)</option>
                        </select>
                    </div>
                </div>

                {{-- Camera Specific Fields --}}
                <div id="duty_mode_row" style="display: none;">
                    <div class="mb-2 mt-1">
                        <strong style="color: #6d28d9; font-size: .9rem;"><i class="fas fa-camera mr-1"></i> AI Camera Duty Modes</strong>
                        <div class="text-muted" style="font-size: .8rem;">Select the primary purpose for this camera stream. You can enable both for dual-purpose functionality.</div>
                    </div>
                    <div class="bm-duty-grid">
                        <div class="bm-duty-tile is-attendance">
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="hidden" name="is_attendance" value="0">
                                <input type="checkbox" class="custom-control-input" id="is_attendance" name="is_attendance" value="1" checked>
                                <label class="custom-control-label" for="is_attendance"></label>
                            </div>
                            <div>
                                <strong><i class="fas fa-user-check mr-1"></i> Attendance Mode</strong>
                                <div class="bm-duty-desc">Logs attendance for recognized faces. Applies a 45s anti-spam cooldown.</div>
                            </div>
                        </div>
                        <div class="bm-duty-tile is-monitoring">
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="hidden" name="is_monitoring" value="0">
                                <input type="checkbox" class="custom-control-input" id="is_monitoring" name="is_monitoring" value="1">
                                <label class="custom-control-label" for="is_monitoring"></label>
                            </div>
                            <div>
                                <strong><i class="fas fa-shield-alt mr-1"></i> Security Monitoring</strong>
                                <div class="bm-duty-desc">Logs EVERY detection event instantly with snapshots, including unknown faces.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bm-card-head" style="border-bottom: none; border-top: 1px solid #f3f4f6;">
                <div class="bm-form-actions w-100">
                    <button type="submit" class="btn bm-btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Device
                    </button>
                    <a href="{{ route('school.biometric.devices.index') }}" class="btn bm-btn-ghost">Cancel</a>
                </div>
            </div>
        </div>
    </form>
@stop

@push('css')
    @include('school.biometric.devices.partials._bm_form_theme')
@endpush

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modeCards = document.querySelectorAll('.bm-mode-option');
        const pushModeInput = document.getElementById('push_mode');
        const ipAddressInput = document.getElementById('ip_address');
        const portInput = document.getElementById('port');
        const networkFields = document.getElementById('network_fields');
        const dutyRow = document.getElementById('duty_mode_row');

        function updateFormFields(mode) {
            modeCards.forEach(c => c.classList.remove('active'));

            const selectedCard = document.querySelector(`.bm-mode-option[data-mode="${mode}"]`);
            if(selectedCard) selectedCard.classList.add('active');

            pushModeInput.value = mode;

            if (mode === 'camera') {
                ipAddressInput.removeAttribute('required');
                portInput.removeAttribute('required');
                networkFields.style.opacity = '0.5';
                networkFields.style.pointerEvents = 'none';
                dutyRow.style.display = 'block';
            } else {
                ipAddressInput.setAttribute('required', 'required');
                portInput.setAttribute('required', 'required');
                networkFields.style.opacity = '1';
                networkFields.style.pointerEvents = 'auto';
                dutyRow.style.display = 'none';
            }
        }

        modeCards.forEach(card => {
            card.addEventListener('click', function() {
                updateFormFields(this.dataset.mode);
            });
        });

        updateFormFields(pushModeInput.value);
    });
</script>
@stop
