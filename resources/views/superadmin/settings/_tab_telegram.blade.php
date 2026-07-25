<form action="{{ route('superadmin.settings.telegram.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-info"><i class="fab fa-telegram-plane"></i> Telegram Bot Monitoring</h5>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Enable Telegram Monitoring</label>
                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                    <input type="checkbox" class="custom-control-input" id="telegram_enabled" name="telegram_enabled" value="1" {{ ($settings['telegram_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="telegram_enabled">Active</label>
                </div>
                <small class="text-muted">Receive real-time platform alerts via Telegram.</small>
            </div>
        </div>
        <div class="col-md-8">
            <div class="callout callout-info py-2">
                <small><i class="fas fa-info-circle"></i> Create a bot via <a href="https://t.me/BotFather" target="_blank">@BotFather</a> on Telegram. Send <code>/newbot</code> and follow the instructions. You'll receive a <strong>Bot Token</strong>. Then get your <strong>Chat ID</strong> from <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a>.</small>
            </div>
        </div>
    </div>

    <hr>

    <div class="row">
        <div class="col-md-8">
            <div class="form-group">
                <label>Bot Token</label>
                <div class="input-group">
                    <input type="text" name="telegram_bot_token" id="telegram_bot_token" class="form-control" placeholder="123456789:ABCdefGHIjklMNOpqrSTUvwxYZ" value="{{ $settings['telegram_bot_token'] ?? '' }}">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-info" onclick="validateTelegramToken()">
                            <i class="fas fa-check-circle"></i> Validate
                        </button>
                    </div>
                </div>
                <div id="telegram_token_result" class="mt-2"></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Chat ID</label>
                <input type="text" name="telegram_chat_id" id="telegram_chat_id" class="form-control" placeholder="e.g. 123456789" value="{{ $settings['telegram_chat_id'] ?? '' }}">
                <small class="text-muted">Your personal or group chat ID.</small>
            </div>
        </div>
    </div>

    <div class="callout callout-warning py-2 mt-2">
        <small><i class="fas fa-exclamation-triangle"></i> <strong>For group chats:</strong> Add your bot to the group, then use the group's Chat ID (it will be negative, e.g. -123456789).</small>
    </div>

    <hr>

    <h6 class="text-uppercase text-muted mb-2" style="letter-spacing:1px;"><i class="fas fa-bell mr-1"></i> Alert Categories</h6>
    <p class="small text-muted mb-2">Choose which automatic alerts this bot sends. Login alerts and the daily summary are always on while monitoring is active.</p>
    <div class="row">
        <div class="col-md-4">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="telegram_alert_health" name="telegram_alert_health" value="1"
                       {{ ($settings['telegram_alert_health'] ?? '1') == '1' ? 'checked' : '' }}>
                <label class="custom-control-label" for="telegram_alert_health">Health &amp; system</label>
            </div>
            <small class="text-muted d-block">Self-test failures/recoveries, backup failures, software updates, stuck imports.</small>
        </div>
        <div class="col-md-4">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="telegram_alert_errors" name="telegram_alert_errors" value="1"
                       {{ ($settings['telegram_alert_errors'] ?? '1') == '1' ? 'checked' : '' }}>
                <label class="custom-control-label" for="telegram_alert_errors">Error digest</label>
            </div>
            <small class="text-muted d-block">One summarized message of new log errors every 30 minutes (never per-error spam).</small>
        </div>
        <div class="col-md-4">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="telegram_alert_security" name="telegram_alert_security" value="1"
                       {{ ($settings['telegram_alert_security'] ?? '1') == '1' ? 'checked' : '' }}>
                <label class="custom-control-label" for="telegram_alert_security">Security</label>
            </div>
            <small class="text-muted d-block">Failed-login bursts, Support Mode sessions, .env changes from the panel.</small>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#testTelegramModal">
            <i class="fas fa-paper-plane"></i> Test Telegram
        </button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Telegram Settings</button>
    </div>
</form>
