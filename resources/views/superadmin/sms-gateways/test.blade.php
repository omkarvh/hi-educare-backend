@extends('adminlte::page')
@section('title', 'Test SMS Gateway')
@section('content_header')
    <h1>Test SMS Gateway: {{ $schema['display_name'] ?? $smsGateway->name }}</h1>
@stop

@section('content')

@if(session('success'))
    <x-adminlte-alert theme="success" title="Success" dismissable>{{ session('success') }}</x-adminlte-alert>
@endif
@if(session('error'))
    <x-adminlte-alert theme="danger" title="Error" dismissable>{{ session('error') }}</x-adminlte-alert>
@endif

@php
    $supportsDlt = in_array('dlt', $schema['features'] ?? [], true);
@endphp

<div class="row">
    <div class="col-md-8">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">Send a Test Message</h3>
            </div>
            <form action="{{ route('superadmin.sms-gateways.send-test', $smsGateway) }}" method="POST">
                @csrf
                <div class="card-body">
                    <p>Enter a phone number (with country code) to send a test message to. This will confirm if your credentials are working correctly.</p>
                    <div class="form-group">
                        <label for="test_phone_number">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="test_phone_number" id="test_phone_number" class="form-control" placeholder="e.g., +919876543210" required>
                    </div>
                    <div class="form-group">
                        <label for="test_message">Message <small class="text-muted">(optional — defaults to a standard test message)</small></label>
                        <textarea name="test_message" id="test_message" class="form-control" rows="2" placeholder="Leave blank for the default test message."></textarea>
                        @if($supportsDlt)
                            <small class="form-text text-muted">DLT routes (India) reject any wording that doesn't exactly match a registered template — paste the approved template text here.</small>
                        @endif
                    </div>

                    @if($supportsDlt)
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="dlt_template_id">DLT Template ID <small class="text-muted">(optional)</small></label>
                                    <input type="text" name="dlt_template_id" id="dlt_template_id" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="dlt_pe_id">DLT PE ID <small class="text-muted">(optional)</small></label>
                                    <input type="text" name="dlt_pe_id" id="dlt_pe_id" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="sender_id">Sender ID <small class="text-muted">(optional)</small></label>
                                    <input type="text" name="sender_id" id="sender_id" class="form-control" placeholder="Overrides the saved sender">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('superadmin.sms-gateways.edit', $smsGateway) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Edit
                    </a>
                    <button type="submit" class="btn btn-info">
                        <i class="fas fa-paper-plane"></i> Send Test SMS
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle"></i> Instructions</h3></div>
            <div class="card-body">
                <p><strong>Credentials Used:</strong></p>
                <ul>
                    <li><strong>Gateway:</strong> {{ $schema['display_name'] ?? $smsGateway->name }}</li>
                    <li><strong>Key/SID:</strong>
                        @if(!empty($smsGateway->credentials['key_id']))
                            <code>{{ substr($smsGateway->credentials['key_id'], 0, 8) }}...</code>
                        @elseif(!empty($smsGateway->credentials['auth_key']) || !empty($smsGateway->credentials['api_url']))
                            <code>configured</code>
                        @else
                            <span class="text-danger">Not configured</span>
                        @endif
                    </li>
                </ul>
                <p>This will use the credentials you just saved to send a message. If it fails, the provider's own response is shown above — double-check API keys, tokens, and any "From" number requirements.</p>
            </div>
        </div>
    </div>
</div>
@stop
