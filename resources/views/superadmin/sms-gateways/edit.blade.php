@extends('adminlte::page')
@section('title', 'Edit SMS Gateway')
@section('content_header')
    <h1>Edit SMS Gateway: {{ $smsGateway->name }}</h1>
@stop

@section('content')

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($smsGateway->name);
@endphp

<div class="row">
    {{-- Main Form Column --}}
    <div class="col-md-8">
        <form method="POST" action="{{ route('superadmin.sms-gateways.update', $smsGateway->id) }}">
            @csrf
            @method('PUT')
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">{{ $schema['display_name'] ?? $smsGateway->name }} — Gateway Configuration</h3>
                </div>
                <div class="card-body">
                    <input type="hidden" name="name" value="{{ $smsGateway->name }}">

                    @if(!$schema)
                        <div class="alert alert-warning">
                            No gateway class is registered for <strong>{{ $smsGateway->name }}</strong> — sends from this row will fail.
                            Known gateways: <code>{{ implode(', ', array_keys(\App\Services\SmsGateways\SmsGatewayRegistry::map())) }}</code>.
                        </div>
                    @endif

                    <h5>Credentials</h5>

                    @if($schema)
                        @include('superadmin.sms-gateways._fields', ['schema' => $schema, 'c' => $smsGateway->credentials ?? [], 'prefix' => 'edit_'])
                    @else
                        {{-- Legacy fallback for rows without a registered class --}}
                        <div class="form-group">
                            <label>API Key / Account SID</label>
                            <input type="text" name="credentials[key_id]" class="form-control" value="{{ $smsGateway->credentials['key_id'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>API Secret / Auth Token</label>
                            <input type="password" name="credentials[key_secret]" class="form-control" value="{{ $smsGateway->credentials['key_secret'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>Other Info (e.g., "From" Number or Sender ID)</label>
                            <input type="text" name="credentials[other]" class="form-control" value="{{ $smsGateway->credentials['other'] ?? '' }}">
                        </div>
                    @endif

                    <hr>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" class="form-control">
                            <option value="1" {{ $smsGateway->is_active ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ !$smsGateway->is_active ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch custom-switch-lg">
                            <input type="hidden" name="is_platform_default" value="0">
                            <input type="checkbox" class="custom-control-input" id="is_platform_default" name="is_platform_default" value="1" {{ $smsGateway->is_platform_default ? 'checked' : '' }}>
                            <label class="custom-control-label" for="is_platform_default">Set as Platform Default SMS Provider</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" name="action" value="save" class="btn btn-primary">Update Gateway</button>
                    <button type="submit" name="action" value="save_and_test" class="btn btn-info ml-2">Save & Send Test Message</button>
                </div>
            </div>
        </form>
    </div>

    {{-- Instructions Sidebar Column --}}
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle"></i> Instructions</h3></div>
            <div class="card-body">
                @if($schema)
                    <p><strong>{{ $schema['display_name'] }}</strong> — {{ ($schema['channel'] ?? 'sms') === 'whatsapp' ? 'WhatsApp' : 'SMS' }} provider ({{ $schema['region'] ?? 'Global' }}).</p>
                    @if(!empty($schema['setup_steps']))
                        <ul>
                            @foreach($schema['setup_steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if(!empty($schema['docs_url']))
                        <p><a href="{{ $schema['docs_url'] }}" target="_blank" rel="noopener">Provider documentation <i class="fas fa-external-link-alt fa-xs"></i></a></p>
                    @endif
                    <hr>
                @endif
                <p><strong>Status:</strong> A gateway must be 'Active' to be used by the system.</p>
                <hr>
                <p><strong>Platform Default:</strong> Toggling this switch makes this gateway the one and only provider used for platform SMS notifications. Any other gateway previously set as default is automatically unset.</p>
                <hr>
                <p><strong>Save & Send Test:</strong> After filling in your credentials, use this button to save them and immediately go to a testing screen to verify they are working correctly.</p>
            </div>
        </div>
    </div>
</div>
@stop
