{{-- Platform Communication Wallet config: the shared Meta WhatsApp + DLT SMS
     credentials used to send on behalf of all opted-in schools. Token is stored
     encrypted; school-level Meta config is unaffected. --}}
<h4 class="mb-1"><i class="fas fa-wallet text-primary"></i> Platform Meta / DLT Configuration</h4>
<p class="text-muted">
    These are the <strong>platform-owned</strong> WhatsApp (Meta Cloud) and SMS (DLT) credentials used for the
    prepaid Communication Wallet. Schools opt in and pay per message from their wallet — they do not enter these.
    Manage per-message pricing in <a href="{{ route('superadmin.comms.rates.index') }}">Rate Cards</a> and balances in
    <a href="{{ route('superadmin.comms.wallets.index') }}">Wallet Oversight</a>.
</p>

<form action="{{ route('superadmin.settings.comms.update') }}" method="POST">
    @csrf

    <h5 class="mt-4 mb-2 text-success"><i class="fab fa-whatsapp"></i> WhatsApp (Meta Cloud API)</h5>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>Phone Number ID</label>
            <input type="text" name="platform_meta_phone_number_id" class="form-control"
                   value="{{ $settings['platform_meta_phone_number_id'] ?? '' }}" placeholder="e.g. 1098xxxxxxxxxx">
        </div>
        <div class="form-group col-md-6">
            <label>WABA ID</label>
            <input type="text" name="platform_meta_waba_id" class="form-control"
                   value="{{ $settings['platform_meta_waba_id'] ?? '' }}" placeholder="WhatsApp Business Account ID">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-8">
            <label>Access Token
                @if (!empty($settings['platform_meta_access_token']))
                    <span class="badge badge-success">Configured</span>
                @else
                    <span class="badge badge-secondary">Not set</span>
                @endif
            </label>
            <input type="password" name="platform_meta_access_token" class="form-control" autocomplete="new-password"
                   placeholder="Leave blank to keep the existing token">
            <small class="text-muted">Stored encrypted. Enter a value only to replace it.</small>
        </div>
        <div class="form-group col-md-4">
            <label>API Version</label>
            <input type="text" name="platform_meta_api_version" class="form-control"
                   value="{{ $settings['platform_meta_api_version'] ?? 'v21.0' }}" placeholder="v21.0">
        </div>
    </div>
    <div class="form-group">
        <label>App Secret
            @if (!empty($settings['platform_meta_app_secret']))
                <span class="badge badge-success">Configured</span>
            @endif
        </label>
        <input type="password" name="platform_meta_app_secret" class="form-control" autocomplete="new-password"
               placeholder="Leave blank to keep the existing secret">
        <small class="text-muted">Used for webhook signature verification. Stored encrypted.</small>
    </div>

    <h5 class="mt-4 mb-2 text-info"><i class="fas fa-sms"></i> SMS (India DLT)</h5>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label>DLT Sender / Header ID</label>
            <input type="text" name="platform_dlt_sender_id" class="form-control"
                   value="{{ $settings['platform_dlt_sender_id'] ?? '' }}" placeholder="e.g. SCHOOL">
        </div>
        <div class="form-group col-md-6">
            <label>DLT Principal Entity (PE) ID</label>
            <input type="text" name="platform_dlt_pe_id" class="form-control"
                   value="{{ $settings['platform_dlt_pe_id'] ?? '' }}" placeholder="TRAI PE ID">
        </div>
    </div>

    <div class="alert alert-warning mt-2">
        <i class="fas fa-info-circle"></i> Message wording on the platform path is fixed by the
        <strong>superadmin-approved</strong> Meta/DLT templates (schools cannot edit it). Approved templates live in the
        platform notification templates (school not set).
    </div>

    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Comms Config</button>
</form>
