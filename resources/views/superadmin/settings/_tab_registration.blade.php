<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    {{-- Marker so the controller knows this tab was submitted (drives the toggle on/off forcing). --}}
    <input type="hidden" name="reg_tab_submitted" value="1">
    <h5 class="section-header header-danger"><i class="fas fa-user-plus"></i> Registration & Onboarding</h5>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Verification Controls</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="reg_enable_email_verification" name="reg_enable_email_verification" value="1" {{ ($settings['reg_enable_email_verification'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="reg_enable_email_verification">Enable Email Verification</label>
                </div>
                <small class="form-text text-muted ml-4">Sends a verification link to the admin's email after registration.</small>

                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-3">
                    <input type="checkbox" class="custom-control-input" id="reg_enable_phone_verification" name="reg_enable_phone_verification" value="1" {{ ($settings['reg_enable_phone_verification'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="reg_enable_phone_verification">Enable WhatsApp OTP Verification</label>
                </div>
                <small class="form-text text-muted ml-4">Sends a 6-digit OTP via <strong>WhatsApp</strong> to verify the phone number during registration.</small>

                @if(empty($settings['platform_whatsapp_api_key'] ?? ''))
                <div class="callout callout-warning py-2 mt-2">
                    <small><i class="fas fa-exclamation-triangle text-warning"></i> <strong>WhatsApp OTP requires</strong> the Platform WhatsApp Gateway to be configured with a valid API Key and Sender Number.</small>
                </div>
                @endif
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Security & Spam Control</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="reg_math_captcha_enabled" name="reg_math_captcha_enabled" value="1" {{ ($settings['reg_math_captcha_enabled'] ?? '1') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="reg_math_captcha_enabled">Enable Math Captcha</label>
                </div>
                <small class="form-text text-muted ml-4">Adds a simple math question to prevent bot registrations.</small>
            </div>

            <hr>

            <div class="form-group">
                <label><i class="fab fa-whatsapp text-success"></i> Two-Factor Login (OTP after password)</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-1">
                    <input type="checkbox" class="custom-control-input" id="otp_enabled_for_schools" name="otp_enabled_for_schools" value="1" {{ ($settings['otp_enabled_for_schools'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="otp_enabled_for_schools">Require an OTP after the password</label>
                </div>
                <small class="form-text text-muted ml-4">
                    <strong>Changes how everyone logs in.</strong> All school users must verify via a WhatsApp/SMS OTP
                    <em>after</em> entering their password. Superadmins are exempt. Make sure your WhatsApp/SMS gateway
                    is configured before turning this on, or users will not receive their code.
                </small>
            </div>

            <div class="form-group">
                <label><i class="fas fa-wand-magic-sparkles text-primary"></i> Passwordless Login (OTP instead of password)</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-1">
                    <input type="checkbox" class="custom-control-input" id="otp_passwordless_enabled" name="otp_passwordless_enabled" value="1" {{ ($settings['otp_passwordless_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="otp_passwordless_enabled">Show "Sign in with OTP" on the login page</label>
                </div>
                <small class="form-text text-muted ml-4">
                    Additive and safe: it offers OTP as an <em>alternative</em> to the password for users who forget it.
                    Nobody's existing login changes. Independent of the two-factor setting above.
                </small>
            </div>

            <hr>

            <div class="form-group">
                <label><i class="fas fa-camera text-info"></i> Face Login (Biometric)</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-1">
                    <input type="checkbox" class="custom-control-input" id="face_login_enabled" name="face_login_enabled" value="1" {{ ($settings['face_login_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="face_login_enabled">Enable Face Login</label>
                </div>
                <small class="form-text text-muted ml-4">Allows users to login using <strong>Face Recognition</strong> from the mobile app or web portal. Face vectors are stored server-side.</small>
            </div>

            @if(($settings['face_login_enabled'] ?? '0') == '1')
            <div class="callout callout-info py-2 mt-1 mb-3">
                <small>
                    <i class="fas fa-external-link-alt text-info"></i>
                    <a href="{{ route('superadmin.face-vectors.index') }}" class="text-info font-weight-bold">Manage Face Vectors →</a>
                    View enrolled faces, generate vectors from photos, and manage enrollments.
                </small>
            </div>
            @endif

            <div class="callout callout-info py-2 mt-2">
                <small><i class="fas fa-info-circle"></i> If <strong>both</strong> Email and WhatsApp OTP are enabled for registration, the WhatsApp OTP acts as the primary gate and email is auto-verified upon successful OTP entry.</small>
            </div>
        </div>
    </div>

    <hr>
    <div class="form-group">
        <label>Post-Registration Notifications (Global)</label>
        <div class="row">
            <div class="col-md-6">
                <div class="custom-control custom-checkbox">
                    <input class="custom-control-input" type="checkbox" id="reg_enable_sms_notification" name="reg_enable_sms_notification" value="1" {{ ($settings['reg_enable_sms_notification'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label for="reg_enable_sms_notification" class="custom-control-label">Send SMS to School Admin</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="custom-control custom-checkbox">
                    <input class="custom-control-input" type="checkbox" id="reg_enable_whatsapp_notification" name="reg_enable_whatsapp_notification" value="1" {{ ($settings['reg_enable_whatsapp_notification'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label for="reg_enable_whatsapp_notification" class="custom-control-label">Send WhatsApp to School Admin</label>
                </div>
            </div>
        </div>
        <small class="form-text text-muted">Requires global SMS/WhatsApp gateways to be configured.</small>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Registration Settings</button>
    </div>
</form>
