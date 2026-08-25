@extends('adminlte::page')
@section('title', 'Platform Settings')

@section('plugins.Select2', true)
@section('plugins.BootstrapSwitch', true)
@section('plugins.Toastr', true)

@section('css')
<style>
    /* One grouped list instead of 12 separate bordered cards — same items,
       roughly half the vertical space and far less visual noise. */
    .nav-pills-custom {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 0.35rem;
        overflow: hidden;
    }
    .nav-pills-custom .nav-link {
        color: #495057;
        background: #fff;
        border: 0;
        border-bottom: 1px solid #edf0f3;
        border-radius: 0;
        margin: 0;
        padding: 0.55rem 0.85rem;
        font-weight: 500;
        transition: background-color .15s ease, color .15s ease;
        font-size: 0.86rem;
        line-height: 1.35;
        display: flex;
        align-items: center;
        position: relative;
    }
    .nav-pills-custom .nav-link:last-child { border-bottom: 0; }
    .nav-pills-custom .nav-link:hover {
        background: #f4f6f9;
        color: #007bff;
    }
    .nav-pills-custom .nav-link.active {
        color: #fff;
        background: #007bff;
    }
    /* Accent bar marks the active row without shifting layout. */
    .nav-pills-custom .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 3px;
        background: #0056b3;
    }
    .nav-pills-custom .nav-link.active i { color: #fff !important; }
    .nav-pills-custom .nav-link i {
        width: 18px;
        text-align: center;
        margin-right: 8px;
        flex: 0 0 18px;
        font-size: 0.95rem;
    }
    .tab-content-custom {
        padding: 0;
    }
    .section-header {
        background: #f4f6f9;
        padding: 10px 16px;
        border-radius: 6px;
        border-left: 4px solid #007bff;
        color: #007bff;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.95rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .section-header i { margin-right: 10px; font-size: 1.1rem; opacity: 0.8; }
    .section-header.header-success { border-left-color: #28a745; color: #1e7e34; background: #eafaf0; }
    .section-header.header-warning { border-left-color: #ffc107; color: #d39e00; background: #fff8e5; }
    .section-header.header-danger  { border-left-color: #dc3545; color: #c82333; background: #fdf0f1; }
    .section-header.header-info    { border-left-color: #17a2b8; color: #117a8b; background: #eaf8fa; }
    .section-header.header-teal    { border-left-color: #20c997; color: #199d76; background: #e8faf4; }
    .tab-pane { min-height: 400px; }
    .tab-save-bar {
        padding: 15px 0 0;
        margin-top: 20px;
        border-top: 1px solid #eee;
    }
    /* On wide screens the 25% nav column is mostly empty space — hand it back
       to the form. Only above 1600px, where the longest label still fits. */
    @media (min-width: 1600px) {
        .settings-nav-col     { flex: 0 0 17%; max-width: 17%; }
        .settings-content-col { flex: 0 0 83%; max-width: 83%; }
    }

    /* Mobile: convert the vertical list back to horizontal scrollable pills */
    @media (max-width: 767.98px) {
        .nav-pills-custom {
            flex-direction: row !important;
            overflow-x: auto;
            flex-wrap: nowrap;
            padding-bottom: 10px;
            -webkit-overflow-scrolling: touch;
            background: transparent;
            border: 0;
            border-radius: 0;
            overflow-y: visible;
        }
        .nav-pills-custom .nav-link {
            white-space: nowrap;
            margin-bottom: 0;
            margin-right: 0.5rem;
            padding: 0.6rem 0.9rem;
            font-size: 0.8rem;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
        }
        .nav-pills-custom .nav-link.active::before { display: none; }
    }
</style>
@stop

@section('content_header')
<h1>Platform Settings</h1>
@stop

@section('content')

@include('partials.demo-settings-lock')

@if(session('success'))
<x-adminlte-alert theme="success" title="Success" dismissable>
    {{ session('success') }}
</x-adminlte-alert>
@endif
@if(session('error'))
<x-adminlte-alert theme="danger" title="Error" dismissable>
    {{ session('error') }}
</x-adminlte-alert>
@endif
@if(session('warning'))
<x-adminlte-alert theme="warning" title="Heads up" dismissable>
    {{ session('warning') }}
</x-adminlte-alert>
@endif

<div class="row">
    {{-- Vertical Tab Navigation --}}
    <div class="col-md-3 col-12 mb-3 settings-nav-col">
        <div class="nav flex-column nav-pills nav-pills-custom" id="settings-tab" role="tablist" aria-orientation="vertical">
            <a class="nav-link active" id="tab-general" data-toggle="pill" href="#content-general" role="tab">
                <i class="fas fa-paint-brush"></i> General & Branding
            </a>
            <a class="nav-link" id="tab-branding" data-toggle="pill" href="#content-branding" role="tab">
                <i class="fas fa-mobile-alt text-teal"></i> App Branding
            </a>
            <a class="nav-link" id="tab-payments" data-toggle="pill" href="#content-payments" role="tab">
                <i class="fas fa-credit-card"></i> Payments
            </a>
            <a class="nav-link" id="tab-subscriptions" data-toggle="pill" href="#content-subscriptions" role="tab">
                <i class="fas fa-sync-alt"></i> Subscriptions
            </a>
            <a class="nav-link" id="tab-dashboard" data-toggle="pill" href="#content-dashboard" role="tab">
                <i class="fas fa-th-large"></i> Dashboard Themes
            </a>
            <a class="nav-link" id="tab-login" data-toggle="pill" href="#content-login" role="tab">
                <i class="fas fa-door-open"></i> Login Page Designs
            </a>
            <a class="nav-link" id="tab-registration" data-toggle="pill" href="#content-registration" role="tab">
                <i class="fas fa-user-plus"></i> Registration & Security
            </a>
            <a class="nav-link" id="tab-whatsapp" data-toggle="pill" href="#content-whatsapp" role="tab">
                <i class="fab fa-whatsapp text-success"></i> WhatsApp Gateway
            </a>
            <a class="nav-link" id="tab-mail" data-toggle="pill" href="#content-mail" role="tab">
                <i class="fas fa-envelope"></i> Mail (SMTP)
            </a>
            <a class="nav-link" id="tab-fcm" data-toggle="pill" href="#content-fcm" role="tab">
                <i class="fas fa-bell"></i> Push Notifications
            </a>
            <a class="nav-link" id="tab-telegram" data-toggle="pill" href="#content-telegram" role="tab">
                <i class="fab fa-telegram-plane"></i> Telegram Bot
            </a>
            <a class="nav-link" id="tab-comms" data-toggle="pill" href="#content-comms" role="tab">
                <i class="fas fa-wallet"></i> Comms Wallet (Meta/DLT)
            </a>
        </div>

        {{-- Context Guide --}}
        <div class="card card-outline card-info shadow-sm mt-3 d-none d-md-block">
            <div class="card-header bg-white border-bottom-0 pb-0">
                <h3 class="card-title text-info font-weight-bold"><i class="fas fa-book-open mr-2"></i> Quick Guide</h3>
            </div>
            <div class="card-body text-sm" id="dynamic-guide">
                @include('superadmin.settings._guides')
            </div>
        </div>
    </div>

    {{-- Tab Content --}}
    <div class="col-md-9 col-12 settings-content-col">
        <div class="card shadow-sm">
            <div class="card-body tab-content-custom">
                <div class="tab-content" id="settings-tabContent">

                    {{-- Tab 1: General & Branding --}}
                    <div class="tab-pane fade show active p-4" id="content-general" role="tabpanel">
                        @include('superadmin.settings._tab_general')
                    </div>

                    {{-- Tab 1b: App Branding (mobile white-label) --}}
                    <div class="tab-pane fade p-4" id="content-branding" role="tabpanel">
                        @include('superadmin.settings._tab_branding')
                    </div>

                    {{-- Tab 2: Payments --}}
                    <div class="tab-pane fade p-4" id="content-payments" role="tabpanel">
                        @include('superadmin.settings._tab_payments')
                    </div>

                    {{-- Tab 3: Subscriptions --}}
                    <div class="tab-pane fade p-4" id="content-subscriptions" role="tabpanel">
                        @include('superadmin.settings._tab_subscriptions')
                    </div>

                    {{-- Tab 4: Dashboard Themes --}}
                    <div class="tab-pane fade p-4" id="content-dashboard" role="tabpanel">
                        @include('superadmin.settings._tab_dashboard')
                    </div>

                    {{-- Tab 4b: Login Page Designs --}}
                    <div class="tab-pane fade p-4" id="content-login" role="tabpanel">
                        @include('superadmin.settings._tab_login')
                    </div>

                    {{-- Tab 5: Registration & Security --}}
                    <div class="tab-pane fade p-4" id="content-registration" role="tabpanel">
                        @include('superadmin.settings._tab_registration')
                    </div>

                    {{-- Tab 6: WhatsApp Gateway --}}
                    <div class="tab-pane fade p-4" id="content-whatsapp" role="tabpanel">
                        @include('superadmin.settings._tab_whatsapp')
                    </div>

                    {{-- Tab 7: Mail (SMTP) --}}
                    <div class="tab-pane fade p-4" id="content-mail" role="tabpanel">
                        @include('superadmin.settings._tab_mail')
                    </div>

                    {{-- Tab 8: FCM (Separate form) --}}
                    <div class="tab-pane fade p-4" id="content-fcm" role="tabpanel">
                        @include('superadmin.settings._tab_fcm')
                    </div>

                    {{-- Tab 9: Telegram (Separate form) --}}
                    <div class="tab-pane fade p-4" id="content-telegram" role="tabpanel">
                        @include('superadmin.settings._tab_telegram')
                    </div>

                    {{-- Tab 10: Communication Wallet — platform Meta/DLT config --}}
                    <div class="tab-pane fade p-4" id="content-comms" role="tabpanel">
                        @include('superadmin.settings._tab_comms')
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modals --}}
@include('superadmin.settings._modals')

@stop

@section('js')
<script>
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap4', width: '100%' });

    $('#currency_selector').on('change', function() {
        $('#currency_symbol_input').val($(this).find('option:selected').data('symbol'));
    });

    $('.custom-file-input').on('change', function() {
        $(this).next('.custom-file-label').html($(this).val().split('\\').pop());
    });

    // Tab ↔ Guide sync
    var guideMap = {
        '#content-general': 'guide-general',
        '#content-payments': 'guide-payments',
        '#content-subscriptions': 'guide-subscriptions',
        '#content-dashboard': 'guide-dashboard',
        '#content-login': 'guide-login',
        '#content-registration': 'guide-registration',
        '#content-whatsapp': 'guide-whatsapp',
        '#content-mail': 'guide-mail',
        '#content-fcm': 'guide-fcm',
        '#content-telegram': 'guide-telegram'
    };
    $('.nav-pills-custom .nav-link').on('shown.bs.tab', function(e) {
        $('.guide-content').addClass('d-none');
        var g = guideMap[$(e.target).attr('href')];
        if (g) $('#' + g).removeClass('d-none');
    });

    // Persist active tab via hash
    var hash = window.location.hash;
    if (hash) {
        var tab = $('.nav-pills-custom a[href="' + hash.replace('content-', 'content-') + '"]');
        if (tab.length) tab.tab('show');
    }
    $('.nav-pills-custom a').on('shown.bs.tab', function(e) {
        history.replaceState(null, null, e.target.hash.replace('#content-', '#content-'));
    });
});

// =========================================================================
// FCM TEST
// =========================================================================
function sendFcmTest() {
    var token = $('#fcm_test_token').val().trim();
    if (!token) { $('#fcm_test_result').html('<div class="alert alert-danger">Please enter a device token.</div>'); return; }
    $('#btnSendFcmTest').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
    $('#fcm_test_result').html('');
    $.ajax({
        url: '{{ route("superadmin.settings.fcm.test") }}',
        method: 'POST',
        data: { _token: '{{ csrf_token() }}', token: token },
        success: function(r) { $('#fcm_test_result').html('<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + r.message + '</div>'); },
        error: function(x) { $('#fcm_test_result').html('<div class="alert alert-danger"><i class="fas fa-times-circle"></i> ' + (x.responseJSON?.message || 'Failed.') + '</div>'); },
        complete: function() { $('#btnSendFcmTest').prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Test Push'); }
    });
}

// =========================================================================
// MAIL TEST
// =========================================================================
function sendMailTest() {
    var email = $('#mail_test_email').val().trim();
    if (!email) { $('#mail_test_result').html('<div class="alert alert-danger">Please enter a test email address.</div>'); return; }
    
    var data = {
        _token: '{{ csrf_token() }}',
        test_email: email,
        mail_host: $('input[name="mail_host"]').val().trim(),
        mail_port: $('input[name="mail_port"]').val().trim(),
        mail_username: $('input[name="mail_username"]').val().trim(),
        mail_password: $('input[name="mail_password"]').val().trim(),
        mail_encryption: $('input[name="mail_encryption"]').val().trim(),
        mail_from_address: $('input[name="mail_from_address"]').val().trim(),
        mail_from_name: $('input[name="mail_from_name"]').val().trim()
    };

    $('#btnSendMailTest').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
    $('#mail_test_result').html('');
    
    $.ajax({
        url: '{{ route("superadmin.settings.mail.test") }}',
        method: 'POST',
        data: data,
        success: function(r) { $('#mail_test_result').html('<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + r.message + '</div>'); },
        error: function(x) { $('#mail_test_result').html('<div class="alert alert-danger"><i class="fas fa-times-circle"></i> ' + (x.responseJSON?.message || 'Failed.') + '</div>'); },
        complete: function() { $('#btnSendMailTest').prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Send Test Mail'); }
    });
}

// =========================================================================
// TELEGRAM
// =========================================================================
function validateTelegramToken() {
    var token = $('#telegram_bot_token').val().trim();
    if (!token) { $('#telegram_token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> Please enter a bot token.</div>'); return; }
    $('#telegram_token_result').html('<div class="text-muted"><i class="fas fa-spinner fa-spin"></i> Validating...</div>');
    $.ajax({
        url: '{{ route("superadmin.settings.telegram.validate") }}',
        method: 'POST',
        data: { _token: '{{ csrf_token() }}', telegram_bot_token: token },
        success: function(r) {
            if (r.ok) { $('#telegram_token_result').html('<div class="text-success"><i class="fas fa-check-circle"></i> Valid! Bot: <strong>' + r.bot_name + '</strong> (@' + r.bot_username + ')</div>'); }
            else { $('#telegram_token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> ' + r.error + '</div>'); }
        },
        error: function(x) { $('#telegram_token_result').html('<div class="text-danger"><i class="fas fa-times-circle"></i> ' + (x.responseJSON?.error || 'Validation failed.') + '</div>'); }
    });
}

function sendTelegramTest() {
    var token = $('#telegram_bot_token').val().trim(), chatId = $('#telegram_chat_id').val().trim();
    if (!token || !chatId) { $('#telegram_test_result').html('<div class="alert alert-danger">Please fill in both Bot Token and Chat ID first.</div>'); return; }
    var btn = $('#btnSendTelegramTest'), orig = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
    $('#telegram_test_result').html('');
    $.ajax({
        url: '{{ route("superadmin.settings.telegram.test") }}',
        type: 'POST',
        data: { _token: '{{ csrf_token() }}', telegram_bot_token: token, telegram_chat_id: chatId },
        success: function(r) { $('#telegram_test_result').html('<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + (r.message || 'Sent!') + '</div>'); },
        error: function(x) { $('#telegram_test_result').html('<div class="alert alert-danger"><i class="fas fa-times-circle"></i> ' + (x.responseJSON?.message || 'Failed.') + '</div>'); },
        complete: function() { btn.prop('disabled', false).html(orig); }
    });
}
</script>
@stop