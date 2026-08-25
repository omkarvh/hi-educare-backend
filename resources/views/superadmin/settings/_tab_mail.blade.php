<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-info"><i class="fas fa-envelope"></i> Mail (SMTP) Settings</h5>

    <div class="row">
        <div class="col-md-5">
            <div class="form-group">
                <label>Use These Settings</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="mail_override_enabled" name="mail_override_enabled" value="1"
                           {{ ($settings['mail_override_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="mail_override_enabled">Active</label>
                </div>
                <small class="text-muted">ON: these settings are used for all platform email and are also written to the server's <code>.env</code> on save (so queued mail — password resets, OTP, registration — uses them too). OFF: the server's existing <code>.env</code> mail settings are left untouched and used as-is.</small>
            </div>
        </div>
        <div class="col-md-7">
            <div class="callout callout-info py-2">
                <small><i class="fas fa-info-circle"></i> Schools that configured their own SMTP always send with their own settings, regardless of this toggle. Common ports: <code>465</code> = ssl, <code>587</code> = tls.</small>
            </div>
        </div>
    </div>

    <hr>

    <div class="row">
        <div class="col-md-8">
            <div class="form-group"><label>Mail Host</label><input type="text" name="mail_host" class="form-control" value="{{ old('mail_host', $settings['mail_host'] ?? '') }}"></div>
        </div>
        <div class="col-md-4">
            <div class="form-group"><label>Mail Port</label><input type="text" name="mail_port" class="form-control" value="{{ old('mail_port', $settings['mail_port'] ?? '') }}"></div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group"><label>Mail Username</label><input type="text" name="mail_username" class="form-control" value="{{ old('mail_username', $settings['mail_username'] ?? '') }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Mail Password</label><input type="password" name="mail_password" class="form-control" value="{{ old('mail_password', $settings['mail_password'] ?? '') }}"></div>
        </div>
    </div>
    <div class="form-group"><label>Mail Encryption</label><input type="text" name="mail_encryption" class="form-control" placeholder="e.g., tls, ssl" value="{{ old('mail_encryption', $settings['mail_encryption'] ?? '') }}"></div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group"><label>Mail From Address</label><input type="email" name="mail_from_address" class="form-control" value="{{ old('mail_from_address', $settings['mail_from_address'] ?? '') }}"></div>
        </div>
        <div class="col-md-6">
            <div class="form-group"><label>Mail From Name</label><input type="text" name="mail_from_name" class="form-control" value="{{ old('mail_from_name', $settings['mail_from_name'] ?? '') }}"></div>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#testMailModal">
            <i class="fas fa-paper-plane"></i> Test Mail
        </button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Mail Settings</button>
    </div>
</form>
