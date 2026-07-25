@csrf
<div class="tpl-card-body">

    {{-- ── Vehicle ── --}}
    <div class="row">
        <div class="col-md-4 form-group">
            <label for="vehicle_number">Vehicle Number / Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('vehicle_number') is-invalid @enderror" name="vehicle_number"
                   value="{{ old('vehicle_number', $vehicle->vehicle_number ?? '') }}" placeholder="e.g., CG04HD7250" required>
            @error('vehicle_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-4 form-group">
            <label for="model">Vehicle Model</label>
            <input type="text" class="form-control @error('model') is-invalid @enderror" name="model"
                   value="{{ old('model', $vehicle->model ?? '') }}" placeholder="e.g., Van">
            @error('model') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-4 form-group">
            <label for="capacity">Seating Capacity</label>
            <input type="number" min="1" class="form-control @error('capacity') is-invalid @enderror" name="capacity"
                   value="{{ old('capacity', $vehicle->capacity ?? '') }}">
            @error('capacity') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="driver_name">Driver Name</label>
            <input type="text" class="form-control @error('driver_name') is-invalid @enderror" name="driver_name"
                   value="{{ old('driver_name', $vehicle->driver_name ?? '') }}">
            @error('driver_name') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group mb-0">
            <label for="driver_phone">Driver Mobile Number</label>
            <input type="text" class="form-control @error('driver_phone') is-invalid @enderror" name="driver_phone"
                   value="{{ old('driver_phone', $vehicle->driver_phone ?? '') }}">
            @error('driver_phone') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>

    {{-- ── Driver app credentials ── --}}
    <div class="veh-section">
        <div class="veh-section-head"><i class="fas fa-mobile-alt"></i> Driver App Credentials</div>
        <div class="tpl-banner mb-3">
            <i class="fas fa-info-circle"></i>
            The driver signs in to the app with the <strong>Vehicle Number</strong> as the username and the password you set here.
        </div>
        <div class="row">
            <div class="col-md-6 form-group mb-0">
                <label for="driver_password">Set Driver Password</label>
                <input type="password" class="form-control @error('driver_password') is-invalid @enderror" name="driver_password"
                       autocomplete="new-password"
                       placeholder="{{ isset($vehicle) ? 'Leave blank to keep current password' : 'Set a password for app login' }}">
                @error('driver_password') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    {{-- ── GPS tracking ── --}}
    <div class="veh-section">
        <div class="veh-section-head"><i class="fas fa-satellite-dish"></i> GPS Tracking Settings</div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="gps_device_imei">GPS Device IMEI <span class="text-muted">(optional if using the app)</span></label>
                <input type="text" class="form-control @error('gps_device_imei') is-invalid @enderror" name="gps_device_imei"
                       value="{{ old('gps_device_imei', $vehicle->gps_device_imei ?? '') }}"
                       placeholder="Enter unique 15-digit ID of the tracker">
                @error('gps_device_imei') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
            <div class="col-md-6 form-group">
                <label for="api_token">API Token <span class="text-danger">*</span></label>
                <div class="input-group">
                    {{-- Readonly so admins don't invent their own keys --}}
                    <input type="text" name="api_token" id="api_token" class="form-control @error('api_token') is-invalid @enderror"
                           placeholder="Click Generate to create a secure token"
                           value="{{ old('api_token', $vehicle->api_token ?? '') }}" readonly>
                    <div class="input-group-append">
                        <button class="btn tpl-btn-ghost" type="button" id="generate-token-btn">Generate</button>
                    </div>
                    @error('api_token') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                <small class="form-text text-muted">Required for both hardware GPS and the Driver App.</small>
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap:10px;">
            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
            <label class="tpl-switch mb-0">
                <input type="checkbox" id="tracking_enabled" name="tracking_enabled" value="1"
                       {{ old('tracking_enabled', isset($vehicle) && $vehicle->tracking_enabled) ? 'checked' : '' }}>
                <span class="slider"></span>
            </label>
            <label for="tracking_enabled" class="mb-0 font-weight-normal" style="cursor:pointer;">
                Enable live tracking for this vehicle
            </label>
        </div>
    </div>

    <div class="form-group mb-0">
        <label for="note">Note</label>
        <textarea name="note" class="form-control @error('note') is-invalid @enderror" rows="2">{{ old('note', $vehicle->note ?? '') }}</textarea>
        @error('note') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.transport.vehicles.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}
    </button>
</div>

@section('css')
<style>
    /* Grouped sub-sections inside the single form card. */
    .veh-section {
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 14px;
        margin: 16px 0;
    }
    .veh-section-head {
        font-size: 13px;
        font-weight: 600;
        color: var(--tpl-text-2);
        margin-bottom: 10px;
    }
    .veh-section-head i { color: var(--tpl-primary); margin-right: 6px; }
</style>
@append

@section('js')
<script>
    document.getElementById('generate-token-btn').addEventListener('click', function() {
        const tokenInput = document.getElementById('api_token');
        const generateBtn = this;
        const original = generateBtn.textContent;
        generateBtn.textContent = 'Generating…';
        generateBtn.disabled = true;

        fetch('{{ route("school.transport.vehicles.generate-api-token") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.api_token) {
                tokenInput.value = data.api_token;
                alert('New API token generated. Save the form to apply it.');
            } else {
                alert('Failed to generate token.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to generate token.');
        })
        .finally(() => {
            generateBtn.textContent = original;
            generateBtn.disabled = false;
        });
    });
</script>
@endsection
