{{-- AJAX drawer content for one SMS gateway. Rendered by SmsGatewayController::show(). --}}
@php
    $g = $smsGateway;
    $c = $g->credentials ?? [];
    $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($g->name);
    $logo = null;
    foreach (['svg','png','webp','jpg','ico'] as $ext) {
        if (file_exists(public_path("images/sms-gateways/{$g->name}.{$ext}"))) { $logo = asset("images/sms-gateways/{$g->name}.{$ext}"); break; }
    }
    $hue = crc32($g->name) % 360;
@endphp

<div class="gwd-head">
    @if($logo)
        <div class="gwd-logo gwd-logo-img"><img src="{{ $logo }}" alt="{{ $g->name }} logo"></div>
    @elseif($g->name === 'Custom')
        <div class="gwd-logo gw-logo-generic"><i class="fas fa-sliders-h"></i></div>
    @else
        <div class="gwd-logo gw-logo-mono" style="background:hsl({{ $hue }},60%,95%);color:hsl({{ $hue }},52%,38%);border-color:hsl({{ $hue }},45%,86%);">{{ strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/','',$g->name),0,2)) }}</div>
    @endif
    <div class="gwd-title">
        <h4>{{ $schema['display_name'] ?? $g->name }}</h4>
        <div class="gwd-meta">{{ ($schema['channel'] ?? 'sms') === 'whatsapp' ? 'WhatsApp' : 'SMS' }} provider · {{ $schema['region'] ?? 'Global' }}</div>
    </div>
    <button type="button" class="gwd-close" data-gwd-close aria-label="Close">&times;</button>
</div>

<div class="gwd-status">
    @if($g->is_active)
        <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Active</span>
    @else
        <span class="gw-pill pill-muted"><i class="fas fa-pause"></i> Inactive</span>
    @endif
    @if($g->is_platform_default)
        <span class="gw-pill pill-default ml-2"><i class="fas fa-star"></i> Platform default</span>
    @endif
</div>

<form method="POST" action="{{ route('superadmin.sms-gateways.update', $g->id) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="name" value="{{ $g->name }}">

    <div class="gwd-group-label">Credentials</div>

    @if($schema)
        @include('superadmin.sms-gateways._fields', ['schema' => $schema, 'c' => $c, 'prefix' => 'gwd_' . $g->id . '_'])
    @else
        <div class="alert alert-warning small">No gateway class is registered for <strong>{{ $g->name }}</strong> — sends from this row will fail. Legacy fields shown below.</div>
        <div class="form-group"><label>API Key / Account SID</label>
            <input type="text" name="credentials[key_id]" class="form-control" value="{{ $c['key_id'] ?? '' }}"></div>
        <div class="form-group"><label>API Secret / Auth Token</label>
            <input type="password" name="credentials[key_secret]" class="form-control" value="{{ $c['key_secret'] ?? '' }}" autocomplete="off"></div>
        <div class="form-group"><label>Other Info <small class="text-muted">("From" number or Sender ID)</small></label>
            <input type="text" name="credentials[other]" class="form-control" value="{{ $c['other'] ?? '' }}"></div>
    @endif

    <div class="gwd-group-label">Settings</div>
    <div class="form-group">
        <label>Status</label>
        <select name="is_active" class="form-control">
            <option value="1" {{ $g->is_active ? 'selected' : '' }}>Active</option>
            <option value="0" {{ !$g->is_active ? 'selected' : '' }}>Inactive</option>
        </select>
    </div>
    <div class="form-group">
        <div class="custom-control custom-switch">
            <input type="hidden" name="is_platform_default" value="0">
            <input type="checkbox" class="custom-control-input" id="gwd_default_{{ $g->id }}" name="is_platform_default" value="1" {{ $g->is_platform_default ? 'checked' : '' }}>
            <label class="custom-control-label" for="gwd_default_{{ $g->id }}">Set as platform default SMS provider</label>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" name="action" value="save" class="btn btn-primary flex-fill">Save</button>
        <button type="submit" name="action" value="save_and_test" class="btn btn-outline-primary flex-fill ml-2">Save &amp; test</button>
    </div>
</form>
