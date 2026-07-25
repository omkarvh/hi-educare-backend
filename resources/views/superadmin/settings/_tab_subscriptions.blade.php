<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-teal"><i class="fas fa-sync-alt"></i> Subscription & Renewal Management</h5>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Reminder Intervals (Days before expiry)</label>
                <input type="text" name="sub_reminder_days" class="form-control @error('sub_reminder_days') is-invalid @enderror" value="{{ old('sub_reminder_days', $settings['sub_reminder_days'] ?? '7, 3, 1') }}" placeholder="e.g. 7, 3, 1">
                <small class="form-text text-muted">Comma-separated days to send renewal reminders.</small>
                @error('sub_reminder_days')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Grace Period (Days after expiry)</label>
                <input type="number" name="sub_grace_period_days" class="form-control @error('sub_grace_period_days') is-invalid @enderror" value="{{ old('sub_grace_period_days', $settings['sub_grace_period_days'] ?? '3') }}" min="0">
                <small class="form-text text-muted">Days to allow access after subscription ends.</small>
                @error('sub_grace_period_days')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>
    <div class="form-group">
        <label>Multi-Channel Reminders</label>
        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
            <input type="checkbox" class="custom-control-input" id="sub_enable_multi_channel" name="sub_enable_multi_channel" value="1" {{ ($settings['sub_enable_multi_channel'] ?? '0') == '1' ? 'checked' : '' }}>
            <label class="custom-control-label" for="sub_enable_multi_channel">Enable SMS/WhatsApp reminders for renewals</label>
        </div>
        <small class="form-text text-muted">Reminders will be sent via Email by default. Enable this to include SMS/WhatsApp.</small>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Subscriptions</button>
    </div>
</form>
