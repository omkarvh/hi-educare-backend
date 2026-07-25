@extends('adminlte::page')
@section('title', 'Edit Gateway')
@section('content_header')
<h1>Edit Gateway: {{ $schema['display_name'] ?? $gateway->name }}</h1>
@stop

@section('content')
<form method="POST" action="{{ route('superadmin.gateways.update', $gateway->id) }}">
    @csrf
    @method('PUT')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Gateway Details</h3>
        </div>
        <div class="card-body">

            <div class="alert alert-info alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h5><i class="icon fas fa-info"></i> Current Payment Mode: <strong>{{ strtoupper($currentMode ?? 'SANDBOX') }}</strong></h5>
                The system is currently using <strong>{{ ucfirst($currentMode ?? 'sandbox') }}</strong> credentials for platform (subscription) payments.
                <a href="{{ route('superadmin.settings.index') }}" class="text-white" style="text-decoration: underline;">Change Mode in Platform Settings</a>
            </div>

            <div class="form-group">
                <label>Gateway Name</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $gateway->name) }}" required>
                <small class="form-text text-muted">Must match the gateway class name (e.g. <code>Razorpay</code> → <code>RazorpayGateway</code>).</small>
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control @error('type') is-invalid @enderror" required>
                    <option value="payment" {{ old('type', $gateway->type) == 'payment' ? 'selected' : '' }}>Payment</option>
                    <option value="sms" {{ old('type', $gateway->type) == 'sms' ? 'selected' : '' }}>SMS</option>
                </select>
                @error('type')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <hr>

            @php
                $fields = $schema['fields'] ?? [
                    ['key' => 'live_key_id',        'label' => 'Live Key ID / API Key',        'type' => 'text',     'scope' => 'live'],
                    ['key' => 'live_key_secret',    'label' => 'Live Key Secret / API Secret', 'type' => 'password', 'scope' => 'live'],
                    ['key' => 'sandbox_key_id',     'label' => 'Sandbox Key ID / API Key',     'type' => 'text',     'scope' => 'sandbox'],
                    ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Key Secret / API Secret','type' => 'password','scope' => 'sandbox'],
                    ['key' => 'webhook_secret',     'label' => 'Webhook Secret',               'type' => 'password', 'scope' => 'shared'],
                ];
                $liveFields = collect($fields)->where('scope', 'live');
                $sandboxFields = collect($fields)->where('scope', 'sandbox');
                $sharedFields = collect($fields)->where('scope', 'shared');
            @endphp

            @unless($schema)
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No gateway class found for <strong>{{ $gateway->name }}</strong>. Showing standard fields. Add
                <code>App\Services\Gateways\{{ ucfirst($gateway->name) }}Gateway</code> for this gateway to function.
            </div>
            @endunless

            @php
                $renderField = function($field) use ($gateway) {
                    $type = $field['type'] ?? 'text';
                    $key = $field['key'];
                    $val = old('credentials.'.$key, $gateway->credentials[$key] ?? '');
                    return view('superadmin.gateways._field', compact('field', 'type', 'key', 'val'));
                };
            @endphp

            @if($liveFields->isNotEmpty())
            <div class="card card-success">
                <div class="card-header"><h3 class="card-title">Live Credentials</h3></div>
                <div class="card-body">
                    @foreach($liveFields as $field) {!! $renderField($field) !!} @endforeach
                </div>
            </div>
            @endif

            @if($sandboxFields->isNotEmpty())
            <div class="card card-warning">
                <div class="card-header"><h3 class="card-title">Sandbox / Test Credentials</h3></div>
                <div class="card-body">
                    @foreach($sandboxFields as $field) {!! $renderField($field) !!} @endforeach
                </div>
            </div>
            @endif

            @if($sharedFields->isNotEmpty())
            <div class="card card-info">
                <div class="card-header"><h3 class="card-title">Webhook / Shared Settings</h3></div>
                <div class="card-body">
                    @foreach($sharedFields as $field) {!! $renderField($field) !!} @endforeach
                </div>
            </div>
            @endif

            <hr>
            <div class="form-group">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" {{ old('is_active', $gateway->is_active) ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !old('is_active', $gateway->is_active) ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Update Gateway</button>
        </div>
    </div>
</form>
@stop
