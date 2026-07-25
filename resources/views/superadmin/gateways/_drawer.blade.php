{{-- AJAX-loaded drawer content for one gateway. Rendered by GatewayController::show(). --}}
@php
    $gid = $gateway->id;
    $display = $schema['display_name'] ?? $gateway->name;
    $fields = $schema['fields'] ?? [
        ['key' => 'live_key_id',        'label' => 'Live Key ID / API Key',        'type' => 'text',     'scope' => 'live',    'help' => ''],
        ['key' => 'live_key_secret',    'label' => 'Live Key Secret / API Secret', 'type' => 'password', 'scope' => 'live',    'help' => ''],
        ['key' => 'sandbox_key_id',     'label' => 'Sandbox Key ID / API Key',     'type' => 'text',     'scope' => 'sandbox', 'help' => ''],
        ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Key Secret / API Secret','type' => 'password','scope' => 'sandbox', 'help' => ''],
        ['key' => 'webhook_secret',     'label' => 'Webhook Secret',               'type' => 'password', 'scope' => 'shared',  'help' => ''],
    ];
    $liveFields    = collect($fields)->where('scope', 'live');
    $sandboxFields = collect($fields)->where('scope', 'sandbox');
    $sharedFields  = collect($fields)->where('scope', 'shared');
    $renderField = function($field) use ($stored) {
        $type = $field['type'] ?? 'text';
        $key  = $field['key'];
        $val  = $stored[$key] ?? '';
        return view('superadmin.gateways._field', compact('field', 'type', 'key', 'val'));
    };
@endphp

<div class="gwd-head">
    @if(!empty($logo))
        <div class="gwd-logo gwd-logo-img"><img src="{{ $logo }}" alt="{{ $display }} logo"></div>
    @else
        <div class="gwd-logo" style="background:{{ $brand['bg'] }};color:{{ $brand['fg'] }};">{{ strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $display), 0, 2)) }}</div>
    @endif
    <div class="gwd-title">
        <h4>{{ $display }}</h4>
        <div class="gwd-meta">
            {{ $schema['region'] ?? 'Global' }}
            <span class="gwd-dot">·</span>
            <span class="text-capitalize">{{ str_replace('_', ' ', $schema['flow'] ?? 'redirect') }} flow</span>
        </div>
    </div>
    <button type="button" class="gwd-close" data-gwd-close aria-label="Close">&times;</button>
</div>

<div class="gwd-status">
    @if($configured)
        <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Configured for {{ strtoupper($mode) }}</span>
    @else
        <span class="gw-pill pill-warn"><i class="fas fa-key"></i> Needs keys for {{ strtoupper($mode) }}</span>
    @endif
    @if(!empty($missingKeys))
        <span class="text-muted small ml-2">Missing: {{ implode(', ', $missingKeys) }}</span>
    @endif
    <a href="{{ route('superadmin.settings.index') }}" class="text-muted small ml-auto">Change mode</a>
</div>

<ul class="nav nav-tabs gwd-tabs" role="tablist">
    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#gwd-cred-{{ $gid }}">Credentials</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#gwd-setup-{{ $gid }}">Setup guide</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#gwd-hook-{{ $gid }}">Webhook</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#gwd-test-{{ $gid }}">Test</a></li>
</ul>

<div class="tab-content gwd-panes">

    {{-- ============ CREDENTIALS ============ --}}
    <div class="tab-pane fade show active" id="gwd-cred-{{ $gid }}">
        @unless($schema)
        <div class="alert alert-warning">
            No driver class for <strong>{{ $gateway->name }}</strong>. Add
            <code>App\Services\Gateways\{{ ucfirst($gateway->name) }}Gateway</code> for it to function.
        </div>
        @endunless

        <form method="POST" action="{{ route('superadmin.gateways.update', $gateway->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="name" value="{{ $gateway->name }}">
            <input type="hidden" name="type" value="{{ $gateway->type }}">

            @if($liveFields->isNotEmpty())
                <div class="gwd-group-label"><span class="gwd-badge live">Live</span> Production credentials</div>
                @foreach($liveFields as $field) {!! $renderField($field) !!} @endforeach
            @endif

            @if($sandboxFields->isNotEmpty())
                <div class="gwd-group-label"><span class="gwd-badge sandbox">Sandbox</span> Test credentials</div>
                @foreach($sandboxFields as $field) {!! $renderField($field) !!} @endforeach
            @endif

            @if($sharedFields->isNotEmpty())
                <div class="gwd-group-label"><span class="gwd-badge shared">Shared</span> Webhook / shared settings</div>
                @foreach($sharedFields as $field) {!! $renderField($field) !!} @endforeach
            @endif

            <div class="form-group mt-3">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" {{ $gateway->is_active ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !$gateway->is_active ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Save credentials</button>
        </form>
    </div>

    {{-- ============ SETUP GUIDE ============ --}}
    <div class="tab-pane fade" id="gwd-setup-{{ $gid }}">
        @if(!empty($schema['setup_steps']))
            <ol class="gwd-steps">
                @foreach($schema['setup_steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
        @else
            <p class="text-muted">No setup steps declared for this gateway. Enter the credentials from your provider dashboard in the Credentials tab.</p>
        @endif

        @if(!empty($schema['docs_url']))
            <a href="{{ $schema['docs_url'] }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-external-link-alt"></i> Provider documentation
            </a>
        @endif
    </div>

    {{-- ============ WEBHOOK ============ --}}
    <div class="tab-pane fade" id="gwd-hook-{{ $gid }}">
        <label class="gwd-group-label">Webhook URL</label>
        <p class="text-muted small mb-2">Paste this into your provider dashboard so payment confirmations reach the platform.</p>
        <div class="gwd-copy">
            <input type="text" class="form-control" readonly value="{{ $webhookUrl }}" id="gwd-hookurl-{{ $gid }}">
            <button type="button" class="btn btn-outline-secondary" data-gwd-copy="gwd-hookurl-{{ $gid }}">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>

        <dl class="gwd-kv">
            <dt>Verification</dt>
            <dd>{{ $verifyLabel }}</dd>
            @if(!empty($webhookMeta['signature_header']))
                <dt>Signature header</dt>
                <dd><code>{{ $webhookMeta['signature_header'] }}</code></dd>
            @endif
        </dl>
    </div>

    {{-- ============ TEST (key-presence, no external calls) ============ --}}
    <div class="tab-pane fade" id="gwd-test-{{ $gid }}">
        <p class="text-muted small mb-3">
            Checks that the required credentials are present for each mode. No connection is made to the provider —
            this only validates that keys are filled in.
        </p>

        @foreach(['live' => 'Live', 'sandbox' => 'Sandbox'] as $m => $mLabel)
            @php $v = $validation[$m] ?? ['required' => [], 'keys' => [], 'ok' => false]; @endphp
            <div class="gwd-test-card {{ $m === $mode ? 'active-mode' : '' }}">
                <div class="gwd-test-head">
                    <span>
                        {{ $mLabel }}
                        @if($m === $mode)<span class="badge badge-info ml-1">active mode</span>@endif
                    </span>
                    @if($v['ok'])
                        <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Ready</span>
                    @else
                        <span class="gw-pill pill-warn"><i class="fas fa-times"></i> Incomplete</span>
                    @endif
                </div>
                @if(empty($v['required']))
                    <div class="text-muted small">No required keys — considered ready once any field is filled.</div>
                @else
                    <ul class="gwd-test-keys">
                        @foreach($v['keys'] as $key => $present)
                            <li>
                                @if($present)
                                    <i class="fas fa-check-circle text-success"></i>
                                @else
                                    <i class="fas fa-times-circle text-muted"></i>
                                @endif
                                <code>{{ $key }}</code>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>

</div>
