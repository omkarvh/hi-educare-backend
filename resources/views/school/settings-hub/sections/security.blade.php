{{-- Native "Security" panel. Posts to school.settings.panel.security. --}}
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-shield-alt' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.settings.panel.security') }}" method="POST">
    @csrf
    <div class="sch-hub-reused">
        <div class="section-header header-info"><i class="fas fa-user-shield"></i> Admin Account Security</div>
        <div class="d-flex align-items-center bg-light p-3 rounded mb-2 border">
            <i class="fas fa-user-shield fa-2x text-info mr-3"></i>
            <div>
                <h6 class="mb-1 font-weight-bold">Administrator Password &amp; Profile</h6>
                <p class="text-muted mb-2 text-sm">Update your personal login password, profile picture and account details.</p>
                <a href="{{ route('school.my-settings.edit') }}" target="_blank" rel="noopener" class="btn btn-sm btn-info shadow-sm">Manage My Account <i class="fas fa-external-link-alt ml-1" style="font-size:.7rem;"></i></a>
            </div>
        </div>

        @if($isOtpFeatureEnabled)
            <div class="section-header"><i class="fas fa-key"></i> Login Security (OTP)</div>
            <div class="form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="otp_enabled" name="otp_enabled" value="1" {{ old('otp_enabled', $school->otp_enabled) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="otp_enabled">Enable OTP on login for all users</label>
                </div>
                <small class="form-text text-muted">Staff, students and parents must enter an OTP sent to their email/phone to log in.</small>
            </div>
        @endif

        <div class="section-header header-warning"><i class="fas fa-exclamation-triangle"></i> Portal Status (Maintenance Mode)</div>
        <div class="form-group">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="maintenance_mode" name="maintenance_mode" value="1" {{ old('maintenance_mode', $school->maintenance_mode) ? 'checked' : '' }}>
                <label class="custom-control-label" for="maintenance_mode">Enable maintenance mode</label>
            </div>
            <p class="form-text text-muted mt-2">When active, <strong>students and parents</strong> are blocked from the portal and mobile app. Staff and admins keep access.</p>
        </div>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Security</button>
    </div>
</form>
