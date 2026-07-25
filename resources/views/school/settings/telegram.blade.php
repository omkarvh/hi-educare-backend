@extends('adminlte::page')
@section('title', 'Telegram Bot Settings')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fab fa-telegram-plane" style="color: var(--tpl-primary);"></i> Telegram Bot Monitoring</h1>
    <a href="{{ route('school.settings.notifications') }}" class="btn btn-sm tpl-btn-ghost">
        <i class="fas fa-arrow-left"></i> Back to Notifications
    </a>
</div>
@stop

@section('content')

@if(session('success'))
<x-adminlte-alert theme="success" title="Success" dismissable>
    {{ session('success') }}
</x-adminlte-alert>
@endif

<div class="row">
    <div class="col-md-8">
        <form action="{{ route('school.settings.telegram.update') }}" method="POST">
            @csrf
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fab fa-telegram-plane"></i> Bot Configuration</div>
                </div>
                <div class="tpl-card-body tpl-form">
                    {{-- Enable Toggle --}}
                    <div class="form-group">
                        <label>Enable Telegram Monitoring</label>
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="telegram_enabled" name="telegram_enabled" value="1" {{ $school->telegram_enabled ? 'checked' : '' }}>
                            <label class="custom-control-label" for="telegram_enabled">Active</label>
                        </div>
                        <small class="text-muted">Receive real-time alerts for your school via Telegram.</small>
                    </div>

                    <hr>

                    {{-- Bot Token --}}
                    <div class="form-group">
                        <label>Bot Token</label>
                        <div class="input-group">
                            <input type="text" name="telegram_bot_token" id="telegram_bot_token" class="form-control" placeholder="123456789:ABCdefGHIjklMNOpqrSTUvwxYZ" value="{{ $school->telegram_bot_token }}">
                            <div class="input-group-append">
                                <button type="button" class="btn tpl-btn-ghost" onclick="validateToken()">
                                    <i class="fas fa-check-circle"></i> Validate
                                </button>
                            </div>
                        </div>
                        <div id="token_result" class="mt-2"></div>
                    </div>

                    {{-- Chat ID --}}
                    <div class="form-group">
                        <label>Chat ID</label>
                        <input type="text" name="telegram_chat_id" id="telegram_chat_id" class="form-control" placeholder="e.g. 123456789 or -987654321" value="{{ $school->telegram_chat_id }}">
                        <small class="text-muted">Your personal Chat ID or group Chat ID. Get it from <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a>.</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="button" class="btn tpl-btn-ghost" onclick="testMessage()">
                        <i class="fab fa-telegram-plane"></i> Send Test Message
                    </button>
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Settings
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Instructions Sidebar --}}
    <div class="col-md-4">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-info-circle"></i> Setup Guide</div>
            </div>
            <div class="tpl-card-body text-sm">
                <p><strong>Step 1:</strong> Open Telegram and message <a href="https://t.me/BotFather" target="_blank">@BotFather</a>.</p>
                <p><strong>Step 2:</strong> Send <code>/newbot</code> and follow prompts. Copy the <strong>Token</strong>.</p>
                <p><strong>Step 3:</strong> Start chatting with your bot (search by username → Start).</p>
                <p><strong>Step 4:</strong> Message <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a> to get your <strong>Chat ID</strong>.</p>
                <p><strong>Step 5:</strong> Paste both values here and Save!</p>
                <hr>
                <div class="tpl-aside-title"><i class="fas fa-bell"></i> Alerts you'll receive</div>
                <ul class="tpl-tips">
                    <li>💸 Fee collections (real-time)</li>
                    <li>✅ Attendance summaries</li>
                    <li>🎓 New student admissions</li>
                    <li>📋 Leave requests</li>
                    <li>📝 Homework assignments</li>
                    <li>🔑 Staff logins</li>
                    <li>📊 Daily summary (9 PM)</li>
                </ul>
                <hr>
                <div class="tpl-banner is-warning mb-0">
                    <small><i class="fas fa-shield-alt"></i> <strong>For group monitoring:</strong> Add the bot to your Telegram group. The Chat ID will be a negative number (e.g. <code>-123456789</code>).</small>
                </div>
            </div>
        </div>
    </div>
</div>

@stop

@section('js')
<script>
    function validateToken() {
        const token = $('#telegram_bot_token').val().trim();
        if (!token) {
            $('#token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> Please enter a bot token.</div>');
            return;
        }

        $('#token_result').html('<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Validating...</div>');

        $.post('{{ route("school.settings.telegram.validate") }}', {
            _token: '{{ csrf_token() }}',
            telegram_bot_token: token
        })
        .done(function(res) {
            if (res.ok) {
                $('#token_result').html('<div class="text-success"><i class="fas fa-check-circle"></i> Valid! Bot: <strong>' + res.bot_name + '</strong> (@' + res.bot_username + ')</div>');
            } else {
                $('#token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> ' + res.error + '</div>');
            }
        })
        .fail(function(xhr) {
            $('#token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> ' + (xhr.responseJSON?.error || 'Validation failed.') + '</div>');
        });
    }

    function testMessage() {
        const token = $('#telegram_bot_token').val().trim();
        const chatId = $('#telegram_chat_id').val().trim();

        if (!token || !chatId) {
            toastr.error('Enter both Bot Token and Chat ID first.');
            return;
        }

        $.post('{{ route("school.settings.telegram.test") }}', {
            _token: '{{ csrf_token() }}',
            telegram_bot_token: token,
            telegram_chat_id: chatId
        })
        .done(function(res) {
            toastr.success(res.message || 'Test message sent! Check your Telegram.');
        })
        .fail(function(xhr) {
            toastr.error(xhr.responseJSON?.message || 'Failed to send test message.');
        });
    }
</script>
@stop
