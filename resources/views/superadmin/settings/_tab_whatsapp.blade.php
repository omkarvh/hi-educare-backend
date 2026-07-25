<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-success"><i class="fab fa-whatsapp"></i> Platform WhatsApp Gateway</h5>
    <p class="text-muted text-sm">Used for registration notifications and system alerts when a school hasn't configured their own gateway.</p>

    <div class="form-group">
        <label>WhatsApp API URL</label>
        <input type="text" name="platform_whatsapp_api_url" class="form-control" value="{{ old('platform_whatsapp_api_url', $settings['platform_whatsapp_api_url'] ?? 'https://scan.modulesfarm.com/send-message') }}">
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>API Key</label>
                <input type="text" name="platform_whatsapp_api_key" class="form-control" value="{{ old('platform_whatsapp_api_key', $settings['platform_whatsapp_api_key'] ?? '') }}">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Sender Number</label>
                <input type="text" name="platform_whatsapp_sender" class="form-control" value="{{ old('platform_whatsapp_sender', $settings['platform_whatsapp_sender'] ?? '') }}" placeholder="e.g. 919876543210">
            </div>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save WhatsApp Settings</button>
    </div>
</form>
