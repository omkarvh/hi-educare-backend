@extends('adminlte::page')
@section('title', 'Social Media Settings')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fab fa-facebook text-primary"></i> Social Media Autopost</h1>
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

@if(session('error'))
<x-adminlte-alert theme="danger" title="Error" dismissable>
    {{ session('error') }}
</x-adminlte-alert>
@endif

<div class="row">
    <div class="col-md-8">
        @if($isConnected)
            {{-- CONNECTED STATE --}}
            <div class="tpl-card mb-3">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-check-circle" style="color: var(--tpl-green);"></i> Connected Accounts</div>
                </div>
                <div class="tpl-card-body">
                    {{-- Facebook Page --}}
                    <div class="d-flex align-items-center p-3 mb-3" style="background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm);">
                        <div class="mr-3">
                            <i class="fab fa-facebook fa-2x text-primary"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-0 font-weight-bold">{{ $config['page_name'] ?? 'Facebook Page' }}</h6>
                            <small class="text-muted">Page ID: {{ $config['page_id'] ?? '-' }}</small>
                        </div>
                        <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i> Active</span>
                    </div>

                    {{-- Instagram Account --}}
                    <div class="d-flex align-items-center p-3 mb-3" style="background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm);">
                        <div class="mr-3">
                            <i class="fab fa-instagram fa-2x" style="color: #E1306C;"></i>
                        </div>
                        <div class="flex-grow-1">
                            @if(!empty($config['ig_user_id']))
                                <h6 class="mb-0 font-weight-bold">{{ '@' . ($config['ig_username'] ?? 'Instagram') }}</h6>
                                <small class="text-muted">IG User ID: {{ $config['ig_user_id'] }}</small>
                            @else
                                <h6 class="mb-0 font-weight-bold text-muted">Not Linked</h6>
                                <small class="text-muted">Connect an Instagram Business Account to your Facebook Page to enable IG posting.</small>
                            @endif
                        </div>
                        @if(!empty($config['ig_user_id']))
                            <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i> Active</span>
                        @else
                            <span class="tpl-chip is-muted"><i class="fas fa-minus-circle mr-1"></i> Not Available</span>
                        @endif
                    </div>

                    {{-- Page Selector (if multiple pages) --}}
                    @if(!empty($config['all_pages']) && count($config['all_pages']) > 1)
                        <div class="form-group mt-4">
                            <label><i class="fas fa-exchange-alt mr-1"></i> Switch Active Page</label>
                            <div class="input-group">
                                <select id="page_selector" class="form-control">
                                    @foreach($config['all_pages'] as $page)
                                        <option value="{{ $page['id'] }}" {{ ($config['page_id'] ?? '') == $page['id'] ? 'selected' : '' }}>
                                            {{ $page['name'] }}
                                            @if(!empty($page['ig']))
                                                (+ IG: {{ '@' . ($page['ig']['username'] ?? '') }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn tpl-btn-ghost" onclick="switchPage()">
                                        <i class="fas fa-exchange-alt"></i> Switch
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Connection Info --}}
                    <div class="mt-3 text-muted small">
                        <i class="fas fa-calendar-alt mr-1"></i> Connected: {{ \Carbon\Carbon::parse($config['connected_at'] ?? now())->format('d M Y, h:i A') }}
                        @if(!empty($config['token_expires_at']))
                            &nbsp;|&nbsp;
                            <i class="fas fa-clock mr-1"></i> Token expires: {{ \Carbon\Carbon::parse($config['token_expires_at'])->diffForHumans() }}
                        @endif
                    </div>
                </div>
                <div class="tpl-card-foot" style="justify-content:space-between;">
                    <form action="{{ route('school.settings.social-media.disconnect') }}" method="POST" onsubmit="return confirm('Are you sure you want to disconnect? Auto-posting to Facebook and Instagram will stop.')">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-unlink mr-1"></i> Disconnect
                        </button>
                    </form>
                    <button type="button" class="btn tpl-btn-primary" onclick="sendTestPost()">
                        <i class="fab fa-facebook mr-1"></i> Send Test Post
                    </button>
                </div>
            </div>

            {{-- Autopost Info --}}
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-robot"></i> Autopost Behavior</div>
                </div>
                <div class="tpl-card-body">
                    <p class="text-muted mb-3">When creating content, you'll see checkboxes to cross-post to your social media accounts. The following content types support autopost:</p>
                    <table class="table table-sm tpl-table mb-0">
                        <thead>
                            <tr>
                                <th>Content Type</th>
                                <th class="text-center">Facebook</th>
                                <th class="text-center">Instagram</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><i class="fas fa-bullhorn text-warning mr-2"></i> School Notices</td>
                                <td class="text-center"><i class="fas fa-check text-success"></i> Text Post</td>
                                <td class="text-center"><i class="fas fa-minus text-muted"></i> Text only — no image</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-calendar-alt text-info mr-2"></i> Events & Holidays</td>
                                <td class="text-center"><i class="fas fa-check text-success"></i> Text Post</td>
                                <td class="text-center"><i class="fas fa-minus text-muted"></i> Text only — no image</td>
                            </tr>
                            <tr>
                                <td><i class="fas fa-images text-success mr-2"></i> Gallery Albums</td>
                                <td class="text-center"><i class="fas fa-check text-success"></i> Photo Post</td>
                                <td class="text-center"><i class="fas fa-check text-success"></i> Photo Post</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="tpl-banner mt-3 mb-0">
                        <small><i class="fas fa-info-circle mr-1"></i> <strong>Instagram requires an image.</strong> Text-only content (notices, events) will only be posted to Facebook. Gallery albums with a cover image will post to both.</small>
                    </div>
                </div>
            </div>
        @else
            {{-- DISCONNECTED STATE --}}
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fab fa-facebook"></i> Connect Your Facebook Page</div>
                </div>
                <div class="tpl-card-body text-center py-5">
                    <i class="fab fa-facebook fa-4x text-primary mb-3"></i>
                    <h4 class="mb-3">Automatically share school content to Facebook & Instagram</h4>
                    <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">
                        Connect your school's Facebook Page to automatically share notices, events, and gallery photos.
                        If your Page has a linked Instagram Business account, those will be cross-posted too.
                    </p>

                    @if(empty(config('services.meta.app_id')))
                        <div class="tpl-banner is-warning d-inline-block">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Not Available:</strong> Meta App credentials are not configured by the platform administrator. Contact support to enable this feature.
                        </div>
                    @else
                        <a href="{{ route('school.settings.social-media.connect') }}" class="btn tpl-btn-primary btn-lg px-5">
                            <i class="fab fa-facebook mr-2"></i> Connect with Facebook
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Instructions Sidebar --}}
    <div class="col-md-4">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-info-circle"></i> Setup Guide</div>
            </div>
            <div class="tpl-card-body text-sm">
                <p><strong>Step 1:</strong> Click "Connect with Facebook" to authorize your school's Facebook Page.</p>
                <p><strong>Step 2:</strong> Log in with the Facebook account that <strong>manages your school's Page</strong>.</p>
                <p><strong>Step 3:</strong> Grant all requested permissions (Page management, posting, etc.)</p>
                <p><strong>Step 4:</strong> Select the Facebook Page to connect if you manage multiple pages.</p>
                <p><strong>Step 5:</strong> Done! When creating notices, events, or uploading gallery photos, you'll see checkboxes to auto-post to social media.</p>
                <hr>
                <p class="text-muted"><i class="fab fa-instagram mr-1"></i> <strong>Instagram:</strong> Your Facebook Page must have a linked <a href="https://help.instagram.com/502981923235522" target="_blank">Instagram Business Account</a> for IG posting to work.</p>
                <hr>
                <div class="tpl-banner is-warning mb-0">
                    <small><i class="fas fa-shield-alt"></i> <strong>Security:</strong> Your tokens are encrypted at rest. Only this school's admin can manage the connection. Tokens auto-refresh before expiry.</small>
                </div>
            </div>
        </div>
    </div>
</div>

@stop

@section('js')
<script>
    function switchPage() {
        const pageId = $('#page_selector').val();
        if (!pageId) return;

        $.post('{{ route("school.settings.social-media.switch-page") }}', {
            _token: '{{ csrf_token() }}',
            page_id: pageId
        })
        .done(function(res) {
            toastr.success(res.message || 'Page switched successfully!');
            setTimeout(() => location.reload(), 1500);
        })
        .fail(function(xhr) {
            toastr.error(xhr.responseJSON?.message || 'Failed to switch page.');
        });
    }

    function sendTestPost() {
        const btn = event.target.closest('button');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Posting...';

        $.post('{{ route("school.settings.social-media.test-post") }}', {
            _token: '{{ csrf_token() }}'
        })
        .done(function(res) {
            toastr.success(res.message || 'Test post sent! Check your Facebook Page.');
        })
        .fail(function(xhr) {
            toastr.error(xhr.responseJSON?.message || 'Failed to send test post.');
        })
        .always(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fab fa-facebook mr-1"></i> Send Test Post';
        });
    }
</script>
@stop
