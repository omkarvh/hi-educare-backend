@extends('adminlte::page')
@section('title', 'Payment Gateway Settings')
@section('content_header')
<h1>Payment Gateway Settings</h1>
@stop

@section('css')
<style>
    .gw-sub-card { margin-top: 1rem; }
    .gw-sub-card .tpl-card-head { padding-top: 12px; padding-bottom: 12px; }
</style>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        @if(session('success'))
        <x-adminlte-alert theme="success" title="Success">
            {{ session('success') }}
        </x-adminlte-alert>
        @endif

        <form action="{{ route('school.gateways.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-credit-card"></i> Online Fee Collection</div>
                </div>
                <div class="tpl-card-body tpl-form">
                    <div class="form-group">
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="hidden" name="online_fee_payment_enabled" value="0">
                            <input type="checkbox" class="custom-control-input" id="online_fee_payment_enabled" name="online_fee_payment_enabled" value="1" {{ old('online_fee_payment_enabled', $school->online_fee_payment_enabled) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="online_fee_payment_enabled">Allow parents to pay school fees online through the Parent Portal.</label>
                        </div>
                    </div>

                    {{-- This entire section is shown/hidden by the toggle switch --}}
                    <div id="gateway_config_fields" style="{{ old('online_fee_payment_enabled', $school->online_fee_payment_enabled) ? '' : 'display: none;' }}">
                        <hr>
                        <div class="form-group">
                            <label for="gateway_id">Payment Provider</label>
                            <select name="gateway_id" id="gateway_id" class="form-control @error('gateway_id') is-invalid @enderror">
                                <option value="">-- Select a Gateway --</option>
                                @foreach($availableGateways as $gateway)
                                <option value="{{ $gateway->id }}" {{ old('gateway_id', $schoolGateway->id ?? null) == $gateway->id ? 'selected' : '' }}>
                                    {{ $gatewaySchemas[$gateway->id]['display_name'] ?? $gateway->name }}
                                    @if(!empty($gatewaySchemas[$gateway->id]['region'])) — {{ $gatewaySchemas[$gateway->id]['region'] }} @endif
                                </option>
                                @endforeach
                            </select>
                            @error('gateway_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-group" id="payment_mode_group">
                            <label for="payment_mode">Payment Mode</label>
                            <select name="payment_mode" id="payment_mode" class="form-control @error('payment_mode') is-invalid @enderror">
                                <option value="sandbox" {{ old('payment_mode', $school->payment_mode) == 'sandbox' ? 'selected' : '' }}>Sandbox (Test Mode)</option>
                                <option value="live" {{ old('payment_mode', $school->payment_mode) == 'live' ? 'selected' : '' }}>Live (Accept Real Payments)</option>
                            </select>
                            @error('payment_mode')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>

                        {{-- ============================================================= --}}
                        {{-- DYNAMIC, SCHEMA-DRIVEN CREDENTIAL FIELDS (one block per gateway) --}}
                        {{-- Only the selected gateway's inputs are enabled, so hidden      --}}
                        {{-- gateways never submit (and never overwrite) their credentials. --}}
                        {{-- ============================================================= --}}
                        @foreach($availableGateways as $gateway)
                            @php
                                $schema = $gatewaySchemas[$gateway->id] ?? null;
                                $fields = $schema['fields'] ?? [];
                                $isSelected = old('gateway_id', $schoolGateway->id ?? null) == $gateway->id;
                                $storedCreds = ($schoolGateway && $schoolGateway->id == $gateway->id) ? ($schoolGateway->pivot->credentials ?? []) : [];
                                $liveFields = collect($fields)->where('scope', 'live');
                                $sandboxFields = collect($fields)->where('scope', 'sandbox');
                                $sharedFields = collect($fields)->where('scope', 'shared');
                            @endphp
                            <div class="gateway-fields" data-gateway-fields="{{ $gateway->id }}" style="{{ $isSelected ? '' : 'display:none;' }}">

                                @if($liveFields->isNotEmpty())
                                <div class="tpl-card gw-sub-card">
                                    <div class="tpl-card-head">
                                        <div class="tpl-card-title"><i class="fas fa-bolt"></i> Live Credentials</div>
                                        <span class="tpl-chip is-green">Live</span>
                                    </div>
                                    <div class="tpl-card-body">
                                        @foreach($liveFields as $field)
                                            @include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if($sandboxFields->isNotEmpty())
                                <div class="tpl-card gw-sub-card">
                                    <div class="tpl-card-head">
                                        <div class="tpl-card-title"><i class="fas fa-flask"></i> Sandbox / Test Credentials</div>
                                        <span class="tpl-chip is-amber">Test</span>
                                    </div>
                                    <div class="tpl-card-body">
                                        @foreach($sandboxFields as $field)
                                            @include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if($sharedFields->isNotEmpty())
                                <div class="tpl-card gw-sub-card">
                                    <div class="tpl-card-head">
                                        <div class="tpl-card-title"><i class="fas fa-plug"></i> Webhook / Shared Settings</div>
                                        <span class="tpl-chip is-blue">Shared</span>
                                    </div>
                                    <div class="tpl-card-body">
                                        <div class="form-group">
                                            <label>Webhook URL (paste this into your gateway dashboard)</label>
                                            <input type="text" class="form-control" readonly value="{{ route('webhooks.handle', ['provider' => strtolower($gateway->name)]) }}" onclick="this.select()">
                                        </div>
                                        @foreach($sharedFields as $field)
                                            @include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                        @endforeach

                        <hr>
                        <h5>Online Payment Surcharge (Optional)</h5>
                        <p class="text-muted">You can add a surcharge to online payments to cover gateway fees. This will be added to the amount the parent pays.</p>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="charge_type">Charge Type</label>
                                    <select name="charge_type" id="charge_type" class="form-control">
                                        <option value="percentage" {{ $schoolGateway?->pivot->charge_type == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                        <option value="fixed" {{ $schoolGateway?->pivot->charge_type == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="charge_amount">Charge Amount / Percentage</label>
                                    <input type="number" step="0.01" name="charge_amount" id="charge_amount" class="form-control" value="{{ $schoolGateway?->pivot->charge_amount ?? 0 }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Settings</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-md-4">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-info-circle"></i> Setup Instructions</div>
            </div>
            <div class="tpl-card-body">
                <div id="instructions_default">
                    <p><strong>Enable Online Payments:</strong> Turn on the switch, then choose your Payment Provider. The exact fields and step-by-step setup for that provider will appear here.</p>
                    <p><strong>Payment Mode:</strong> Use <em>Sandbox</em> to test with fake cards, then switch to <em>Live</em> to accept real money.</p>
                </div>
                @foreach($availableGateways as $gateway)
                    @php $schema = $gatewaySchemas[$gateway->id] ?? null; @endphp
                    <div class="gateway-instructions" data-gateway-instructions="{{ $gateway->id }}" style="display:none;">
                        <h5 class="mb-2">{{ $schema['display_name'] ?? $gateway->name }} setup</h5>
                        @if(!empty($schema['setup_steps']))
                        <ol class="pl-3">
                            @foreach($schema['setup_steps'] as $step)
                            <li class="mb-2">{{ $step }}</li>
                            @endforeach
                        </ol>
                        @endif
                        <p class="mb-1"><strong>Webhook URL:</strong></p>
                        <input type="text" class="form-control form-control-sm mb-2" readonly value="{{ route('webhooks.handle', ['provider' => strtolower($gateway->name)]) }}" onclick="this.select()">
                        @if(!empty($schema['docs_url']))
                        <a href="{{ $schema['docs_url'] }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Official documentation</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    // Gateway metadata for client-side flow handling.
    const gatewayMeta = @json(collect($gatewaySchemas)->map(fn($s) => ['flow' => is_array($s) ? ($s['flow'] ?? 'js_modal') : 'js_modal'])->all());

    function toggleConfig() {
        document.getElementById('gateway_config_fields').style.display =
            document.getElementById('online_fee_payment_enabled').checked ? 'block' : 'none';
    }

    function refreshGatewayView() {
        const id = document.getElementById('gateway_id').value;

        // Show only the selected gateway's field block; enable only its inputs.
        document.querySelectorAll('.gateway-fields').forEach(function (block) {
            const match = block.getAttribute('data-gateway-fields') === id;
            block.style.display = match ? 'block' : 'none';
            block.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.disabled = !match;
            });
        });

        // Instructions panel.
        document.getElementById('instructions_default').style.display = id ? 'none' : 'block';
        document.querySelectorAll('.gateway-instructions').forEach(function (block) {
            block.style.display = block.getAttribute('data-gateway-instructions') === id ? 'block' : 'none';
        });

        // QR flow (e.g. UPI QR) has no sandbox/live distinction — force live and hide the mode selector.
        const flow = (gatewayMeta[id] || {}).flow;
        const modeGroup = document.getElementById('payment_mode_group');
        if (flow === 'qr' || flow === 'manual') {
            document.getElementById('payment_mode').value = 'live';
            modeGroup.style.display = 'none';
        } else {
            modeGroup.style.display = 'block';
        }
    }

    document.getElementById('online_fee_payment_enabled').addEventListener('change', toggleConfig);
    document.getElementById('gateway_id').addEventListener('change', refreshGatewayView);
    document.addEventListener('DOMContentLoaded', refreshGatewayView);
</script>
@stop
